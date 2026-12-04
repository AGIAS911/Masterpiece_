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
                fn ($q) => $q->where('target_role', $role)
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

        $updated = Subscription::where('user_id', $user->id)
            ->where('status', 'active')
            ->update(['status' => 'expired']);

        if ($updated === 0) {
            return response()->json([
                'message' => 'No active subscription found.',
            ], 404);
        }

        return response()->json([
            'message' => 'Subscription cancelled successfully. Your account is now on the Free Tier.',
            'features' => $this->gate->getFeatures($user),
        ]);
    }
}