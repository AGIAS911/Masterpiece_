<?php

namespace App\Http\Controllers\Api\Guardian;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use App\Models\DoctorCareSubscription;
use App\Models\DoctorPatient;
use App\Models\Patient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GuardianCareSubscriptionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $subscriptions = DoctorCareSubscription::with([
            'doctor.user:id,name',
            'patients.user:id,name',
        ])
            ->where('guardian_id', $request->user()->id)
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
            ->whereHas('patients', fn ($q) => $q->whereIn('patients.id', $patientIds))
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

        $careSubscription->load(['doctor.user:id,name', 'patients.user:id,name']);

        return response()->json([
            'message' => 'Care request sent! The doctor will review your child profile and respond shortly.',
            'care_subscription' => $careSubscription,
        ], 201);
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

        $careSubscription->load(['doctor.user:id,name', 'patients.user:id,name']);

        return response()->json([
            'message' => $wasActive
                ? 'Doctor care subscription cancelled and care link ended.'
                : 'Care request cancelled.',
            'care_subscription' => $careSubscription,
        ]);
    }
}