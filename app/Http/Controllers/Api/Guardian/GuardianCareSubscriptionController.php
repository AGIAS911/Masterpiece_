<?php

namespace App\Http\Controllers\Api\Guardian;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use App\Models\DoctorCareSubscription;
use App\Models\DoctorPatient;
use App\Models\Patient;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Stripe\Checkout\Session as StripeSession;
use Stripe\Stripe;
use Throwable;

class GuardianCareSubscriptionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $subscriptions = DoctorCareSubscription::with($this->careRelations())
            ->where('guardian_id', $request->user()->id)
            ->orderByRaw("FIELD(status, 'active', 'approved_unpaid', 'pending_review', 'rejected', 'cancelled', 'expired')")
            ->latest('id')
            ->get();

        return response()->json([
            'care_subscriptions' => $subscriptions,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $guardian = $request->user();

        $validated = $request->validate([
            'doctor_id' => ['required', 'integer', 'exists:doctors,id'],
            'patient_ids' => ['required', 'array', 'min:1'],
            'patient_ids.*' => ['required', 'integer', 'distinct', 'exists:patients,id'],
            'guardian_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $doctor = Doctor::with('user:id,name')
            ->where('id', $validated['doctor_id'])
            ->where('status', 'approved')
            ->first();

        if (! $doctor) {
            return response()->json(['message' => 'Selected doctor is not available.'], 404);
        }

        $unitFee = (float) $doctor->monthly_care_fee;
        if ($unitFee <= 0) {
            return response()->json([
                'message' => 'This doctor has not set a monthly care subscription fee yet.',
            ], 422);
        }

        $patientIds = array_values(array_unique(array_map('intval', $validated['patient_ids'])));

        $ownedCount = Patient::where('guardian_id', $guardian->id)
            ->whereIn('id', $patientIds)
            ->count();

        if ($ownedCount !== count($patientIds)) {
            return response()->json(['message' => 'One or more selected children do not belong to your account.'], 403);
        }

        $alreadyOpen = DoctorCareSubscription::where('guardian_id', $guardian->id)
            ->where('doctor_id', $doctor->id)
            ->whereIn('status', ['pending_review', 'approved_unpaid', 'active'])
            ->whereHas('patients', fn($q) => $q->whereIn('patients.id', $patientIds))
            ->exists();

        if ($alreadyOpen) {
            return response()->json([
                'message' => 'You already have an active or pending care request with this doctor for one of the selected children.',
            ], 422);
        }

        $childrenCount = count($patientIds);
        $subtotal = round($unitFee * $childrenCount, 2);

        $careSubscription = DB::transaction(function () use ($guardian, $doctor, $patientIds, $childrenCount, $unitFee, $subtotal, $validated) {
            $subscription = DoctorCareSubscription::create([
                'guardian_id' => $guardian->id,
                'doctor_id' => $doctor->id,
                'status' => 'pending_review',
                'children_count' => $childrenCount,
                'unit_monthly_fee' => $unitFee,
                'subtotal_amount' => $subtotal,
                'discount_amount' => 0,
                'final_amount' => $subtotal,
                'guardian_note' => $validated['guardian_note'] ?? null,
            ]);

            $subscription->patients()->attach($patientIds);

            return $subscription;
        });

        $careSubscription->load($this->careRelations());
        return response()->json([
            'message' => 'Care request sent! The doctor will review your child profile and respond shortly.',
            'care_subscription' => $careSubscription,
        ], 201);
    }

    public function createStripeCheckout(Request $request, DoctorCareSubscription $careSubscription): JsonResponse
    {
        $secret = config('services.stripe.secret');
        if (! $secret) {
            return response()->json(['message' => 'Stripe is not configured in .env.'], 500);
        }

        $guardian = $request->user();
        if ((int) $careSubscription->guardian_id !== (int) $guardian->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        if ($careSubscription->status !== 'approved_unpaid') {
            return response()->json([
                'message' => 'This care subscription is not awaiting payment.',
            ], 422);
        }

        $finalAmount = (float) $careSubscription->final_amount;
        if ($finalAmount <= 0) {
            return response()->json([
                'message' => 'No payment is required for this care subscription.',
            ], 422);
        }

        $validated = $request->validate([
            'return_to' => ['nullable', 'in:doctors,plans'],
        ]);

        $careSubscription->load(['doctor.user:id,name', 'patients.user:id,name']);

        $doctorName = preg_replace('/^dr\.?\s+/i', '', trim((string) ($careSubscription->doctor?->user?->name ?? 'Specialist')));
        $childrenNames = $careSubscription->patients->map(fn($p) => $p->user?->name ?? 'Child')->implode(', ');
        $discountNote = (float) $careSubscription->discount_amount > 0
            ? " (includes {$careSubscription->discount_amount} JOD doctor discount)"
            : '';

        $redirectBase = ($validated['return_to'] ?? 'doctors') === 'plans'
            ? url('/guardian/plans')
            : url('/guardian/doctors');

        $amountCents = max(100, (int) round($finalAmount * 140));

        Stripe::setApiKey($secret);

        try {
            $session = StripeSession::create([
                'mode' => 'payment',
                'customer_email' => $guardian->email,
                'line_items' => [[
                    'price_data' => [
                        'currency' => 'usd',
                        'unit_amount' => $amountCents,
                        'product_data' => [
                            'name' => "Tawazun Care — Dr. {$doctorName}",
                            'description' => "30-day monthly care for {$careSubscription->children_count} child(ren): {$childrenNames}{$discountNote}",
                        ],
                    ],
                    'quantity' => 1,
                ]],
                'metadata' => [
                    'type' => 'doctor_care',
                    'care_subscription_id' => (string) $careSubscription->id,
                    'guardian_id' => (string) $guardian->id,
                    'doctor_id' => (string) $careSubscription->doctor_id,
                ],
                'success_url' => "{$redirectBase}?care_stripe_session_id={CHECKOUT_SESSION_ID}",
                'cancel_url' => "{$redirectBase}?care_stripe_canceled=1",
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

        $guardian = $request->user();
        $careSubId = (int) ($session->metadata->care_subscription_id ?? 0);
        $careSubscription = DoctorCareSubscription::with(['doctor.user:id,name', 'patients.user:id,name'])
            ->find($careSubId);

        if (! $careSubscription) {
            return response()->json(['message' => 'Care subscription not found.'], 404);
        }

        if ((int) $careSubscription->guardian_id !== (int) $guardian->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $existingPayment = Payment::where('transaction_ref', $session->id)->first();
        if ($existingPayment || $careSubscription->status === 'active') {
            return response()->json([
                'message' => 'Doctor care subscription is already active.',
                'care_subscription' => $careSubscription,
            ]);
        }

        [$updatedSubscription, $payment] = DB::transaction(function () use ($careSubscription, $guardian, $session) {
            $careSubscription->update([
                'status' => 'active',
                'starts_at' => now(),
                'ends_at' => now()->addDays(30),
                'stripe_session_id' => $session->id,
            ]);

            $payment = Payment::create([
                'user_id' => $guardian->id,
                'care_subscription_id' => $careSubscription->id,
                'doctor_id' => $careSubscription->doctor_id,
                'amount' => $careSubscription->final_amount,
                'method' => 'stripe',
                'status' => 'paid',
                'transaction_ref' => $session->id,
                'paid_at' => now(),
            ]);

            $patientIds = $careSubscription->patients()->pluck('patients.id')->all();
            foreach ($patientIds as $patientId) {
                DoctorPatient::updateOrCreate(
                    [
                        'doctor_id' => $careSubscription->doctor_id,
                        'patient_id' => $patientId,
                    ],
                    [
                        'status' => 'active',
                        'started_at' => now(),
                    ]
                );
            }

            return [$careSubscription->refresh()->load($this->careRelations()), $payment];
        });

        return response()->json([
            'message' => 'Payment confirmed! Monthly doctor care is now active for your child(ren).',
            'care_subscription' => $updatedSubscription,
            'payment' => $payment,
        ]);
    }

    public function cancel(Request $request, DoctorCareSubscription $careSubscription): JsonResponse
    {
        if ((int) $careSubscription->guardian_id !== (int) $request->user()->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        if (! in_array($careSubscription->status, ['pending_review', 'approved_unpaid', 'active'], true)) {
            return response()->json(['message' => 'This care subscription cannot be cancelled.'], 422);
        }

        $wasActive = $careSubscription->status === 'active';

        DB::transaction(function () use ($careSubscription, $wasActive) {
            $careSubscription->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
            ]);

            if ($wasActive) {
                $patientIds = $careSubscription->patients()->pluck('patients.id')->all();

                DoctorPatient::where('doctor_id', $careSubscription->doctor_id)
                    ->whereIn('patient_id', $patientIds)
                    ->where('status', 'active')
                    ->update(['status' => 'ended']);
            }
        });

        $careSubscription->load($this->careRelations());

        return response()->json([
            'message' => $wasActive
                ? 'Doctor care subscription cancelled and care link ended.'
                : 'Care request cancelled.',
            'care_subscription' => $careSubscription,
        ]);
    }


    private function careRelations(): array
    {
        return [
            'doctor.user:id,name,phone_number,email',
            'doctor.schedules' => fn($q) => $q
                ->where('is_active', true)
                ->orderBy('day_of_week')
                ->orderBy('start_time'),
            'patients.user:id,name',
        ];
    }
}
