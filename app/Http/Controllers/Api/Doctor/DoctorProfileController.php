<?php

namespace App\Http\Controllers\Api\Doctor;

use App\Http\Controllers\Controller;
use App\Services\SubscriptionGateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DoctorProfileController extends Controller
{
    public function __construct(
        private SubscriptionGateService $gate
    ) {}

    public function show(Request $request): JsonResponse
    {
        $user = $request->user()->load(['doctor.schedules']);

        return response()->json([
            'user' => $user,
            'quota' => $this->gate->doctorQuota($user),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $user = $request->user();
        $doctor = $user->doctor;

        if (! $doctor) {
            return response()->json(['message' => 'Doctor profile not found.'], 404);
        }

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'phone_number' => ['sometimes', 'string', 'max:30'],
            'specialization' => ['sometimes', 'string', 'max:150'],
            'experience_years' => ['sometimes', 'integer', 'min:0', 'max:70'],
            'consultation_mode' => ['sometimes', 'in:online_only,clinic_only,both'],
            'clinic_address' => ['nullable', 'string', 'max:255'],
            'bio' => ['nullable', 'string', 'max:2000'],
            'online_fee' => ['sometimes', 'numeric', 'min:0'],
            'clinic_fee' => ['sometimes', 'numeric', 'min:0'],
            'monthly_care_fee' => ['sometimes', 'numeric', 'min:0'],
        ]);

        $userFields = collect($validated)->only(['name', 'phone_number'])->toArray();
        if (! empty($userFields)) {
            $user->update($userFields);
        }

        $doctorFields = collect($validated)->except(['name', 'phone_number'])->toArray();
        if (! empty($doctorFields)) {
            $doctor->update($doctorFields);
        }

        return response()->json([
            'message' => 'Doctor profile updated successfully.',
            'user' => $user->fresh(['doctor']),
            'quota' => $this->gate->doctorQuota($user),
        ]);
    }
}