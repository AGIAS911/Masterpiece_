<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\SubscriptionDetail;
use App\Services\SubscriptionGateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Stripe\Checkout\Session as StripeSession;
use Stripe\Stripe;
use Throwable;

class SubscriptionController extends Controller
{
    public function __construct(
        private SubscriptionGateService $gate
    ) {}

    public function plans(Request $request): JsonResponse
    {
        $role = $request->query('target_role');

        $plans = SubscriptionDetail::query()
            ->where('is_active', true)
            ->when(
                in_array($role, ['doctor', 'guardian', 'patient'], true),
                fn($q) => $q->where('target_role', $role)
            )
            ->orderBy('target_role')
            ->orderBy('price')
            ->get();

        return response()->json([
            'plans' => $plans,
        ]);
    }

    public function current(Request $request): JsonResponse
    {
        $user = $request->user();
        $active = $user->activeSubscription()->with('plan')->first();

        $history = Subscription::where('user_id', $user->id)
            ->with('plan')
            ->latest()
            ->limit(10)
            ->get();

        $quota = match ($user->primary_role) {
            'guardian' => $this->gate->guardianQuota($user),
            'doctor' => $this->gate->doctorQuota($user),
            default => [
                'plan_name' => $active?->plan?->name ?? 'Free Tier',
                'plan_slug' => $active?->plan?->slug ?? 'free',
                'features' => $this->gate->getFeatures($user),
            ],
        };

        return response()->json([
            'active_subscription' => $active,
            'quota' => $quota,
            'history' => $history,
        ]);
    }

    public function subscribe(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! in_array($user->primary_role, ['doctor', 'guardian', 'patient'], true)) {
            return response()->json([
                'message' => 'This account role does not require a subscription.',
            ], 403);
        }

        $validated = $request->validate([
            'plan_slug' => ['required_without:plan_id', 'nullable', 'string', 'exists:subscriptions_details,slug'],
            'plan_id' => ['required_without:plan_slug', 'nullable', 'integer', 'exists:subscriptions_details,id'],
            'payment_method' => ['nullable', 'in:stripe'],
            'transaction_ref' => ['nullable', 'string', 'max:255'],
        ]);

        $plan = ! empty($validated['plan_id'])
            ? SubscriptionDetail::find($validated['plan_id'])
            : SubscriptionDetail::where('slug', $validated['plan_slug'])->first();

        if (! $plan || ! $plan->is_active) {
            return response()->json([
                'message' => 'Selected subscription plan is not available.',
            ], 422);
        }

        if ($plan->target_role !== $user->primary_role) {
            return response()->json([
                'message' => "This plan is only available for {$plan->target_role} accounts.",
            ], 403);
        }

        $isTrial = (float) $plan->price <= 0 || str_contains($plan->slug, 'trial');

        if ($isTrial) {
            $alreadyUsedTrial = Subscription::where('user_id', $user->id)
                ->where('is_trial', true)
                ->exists();

            if ($alreadyUsedTrial) {
                return response()->json([
                    'message' => 'You have already used your free trial.',
                ], 422);
            }
        }

        $durationDays = max(1, (int) ($plan->duration ?? 30));

        [$subscription, $payment] = DB::transaction(function () use ($user, $plan, $validated, $isTrial, $durationDays) {
            Subscription::where('user_id', $user->id)
                ->where('status', 'active')
                ->update(['status' => 'expired']);

            $subscription = Subscription::create([
                'sub_id' => $plan->id,
                'user_id' => $user->id,
                'status' => 'active',
                'is_trial' => $isTrial,
                'from_date' => now()->toDateString(),
                'to_date' => now()->addDays($durationDays)->toDateString(),
            ]);

            $payment = null;
            if (! $isTrial) {
                $payment = Payment::create([
                    'user_id' => $user->id,
                    'subscription_id' => $subscription->id,
                    'amount' => $plan->price,
                    'method' => 'stripe',
                    'status' => 'paid',
                    'transaction_ref' => $validated['transaction_ref'] ?? 'STR-' . strtoupper(Str::random(12)),
                    'paid_at' => now(),
                ]);
            }

            return [$subscription, $payment];
        });

        $subscription->load('plan');

        return response()->json([
            'message' => 'Subscription activated successfully.',
            'subscription' => $subscription,
            'payment' => $payment,
            'features' => $this->gate->getFeatures($user),
        ], 201);
    }


    public function cancel(Request $request): JsonResponse
    {
        $user = $request->user();

        $active = Subscription::where('user_id', $user->id)
            ->where('status', 'active')
            ->whereDate('to_date', '>=', now()->toDateString())
            ->latest('id')
            ->first();

        if (! $active) {
            return response()->json([
                'message' => 'No active subscription found to cancel.',
            ], 404);
        }

        $active->update(['status' => 'cancelled']);

        return response()->json([
            'message' => "Subscription cancelled. You will keep full access until {$active->to_date} with no renewal.",
            'subscription' => $active->load('plan'),
            'features' => $this->gate->getFeatures($user),
        ]);
    }

    public function createStripeCheckout(Request $request): JsonResponse
    {
        $secret = config('services.stripe.secret');
        if (! $secret) {
            return response()->json(['message' => 'Stripe is not configured in .env.'], 500);
        }

        $user = $request->user();

        $validated = $request->validate([
            'plan_id' => ['nullable', 'integer', 'exists:subscriptions_details,id'],
            'plan_slug' => ['nullable', 'string', 'exists:subscriptions_details,slug'],
        ]);

        $plan = ! empty($validated['plan_id'])
            ? SubscriptionDetail::find($validated['plan_id'])
            : (! empty($validated['plan_slug'])
                ? SubscriptionDetail::where('slug', $validated['plan_slug'])->first()
                : SubscriptionDetail::where('target_role', $user->primary_role)
                ->where('is_active', true)
                ->where('price', '>', 0)
                ->orderBy('price')
                ->first());

        if (! $plan || ! $plan->is_active || $plan->target_role !== $user->primary_role) {
            return response()->json(['message' => 'No valid paid plan found for your role.'], 422);
        }

        Stripe::setApiKey($secret);

        $redirectBase = $user->primary_role === 'doctor'
            ? url('/doctor/dashboard')
            : url('/guardian/dashboard');

        $amountCents = max(100, (int) round((float) $plan->price * 140));

        try {
            $session = StripeSession::create([
                'mode' => 'payment',
                'customer_email' => $user->email,
                'line_items' => [[
                    'price_data' => [
                        'currency' => 'usd',
                        'unit_amount' => $amountCents,
                        'product_data' => [
                            'name' => "Tawazun — {$plan->name}",
                            'description' => "Subscription ({$plan->duration} days)",
                        ],
                    ],
                    'quantity' => 1,
                ]],
                'metadata' => [
                    'user_id' => (string) $user->id,
                    'plan_id' => (string) $plan->id,
                ],
                'success_url' => "{$redirectBase}?stripe_session_id={CHECKOUT_SESSION_ID}",
                'cancel_url' => "{$redirectBase}?stripe_canceled=1",
            ]);

            return response()->json([
                'checkout_url' => $session->url,
                'session_id' => $session->id,
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'message' => 'Failed to create Stripe checkout session.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 502);
        }
    }

    public function verifyStripeSession(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'session_id' => ['required', 'string'],
        ]);

        Stripe::setApiKey(config('services.stripe.secret'));

        try {
            $session = StripeSession::retrieve($validated['session_id']);
        } catch (Throwable) {
            return response()->json(['message' => 'Invalid Stripe session.'], 422);
        }

        if ($session->payment_status !== 'paid') {
            return response()->json(['message' => 'Payment not completed yet.'], 402);
        }

        $user = $request->user();
        $existingActive = $user->activeSubscription()->with('plan')->first();
        if ($existingActive && (float) ($existingActive->plan?->price ?? 0) > 0) {
            return response()->json([
                'message' => "You already have an active subscription until {$existingActive->to_date}.",
            ], 422);
        }
        $planId = (int) ($session->metadata->plan_id ?? 0);
        $plan = SubscriptionDetail::find($planId);

        if (! $plan) {
            return response()->json(['message' => 'Plan not found.'], 404);
        }

        $existing = Payment::where('transaction_ref', $session->id)->first();
        if ($existing) {
            return response()->json([
                'message' => 'Subscription is already active.',
                'features' => $this->gate->getFeatures($user),
            ]);
        }

        $durationDays = max(1, (int) ($plan->duration ?? 30));

        [$subscription, $payment] = DB::transaction(function () use ($user, $plan, $session, $durationDays) {
            Subscription::where('user_id', $user->id)
                ->where('status', 'active')
                ->update(['status' => 'expired']);

            $subscription = Subscription::create([
                'sub_id' => $plan->id,
                'user_id' => $user->id,
                'status' => 'active',
                'is_trial' => false,
                'from_date' => now()->toDateString(),
                'to_date' => now()->addDays($durationDays)->toDateString(),
            ]);

            $payment = Payment::create([
                'user_id' => $user->id,
                'subscription_id' => $subscription->id,
                'amount' => $plan->price,
                'method' => 'stripe',
                'status' => 'paid',
                'transaction_ref' => $session->id,
                'paid_at' => now(),
            ]);

            return [$subscription, $payment];
        });

        return response()->json([
            'message' => "Payment confirmed! {$plan->name} is now active.",
            'subscription' => $subscription->load('plan'),
            'payment' => $payment,
            'features' => $this->gate->getFeatures($user),
        ]);
    }
}
