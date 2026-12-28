<?php

namespace App\Http\Controllers\Api\Doctor;

use App\Http\Controllers\Controller;
use App\Models\DoctorPatient;
use App\Models\Patient;
use App\Models\TreatmentPlan;
use App\Models\XpTransaction;
use App\Services\SubscriptionGateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DoctorPatientController extends Controller
{
    public function __construct(
        private SubscriptionGateService $gate
    ) {}


    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $status = $request->query('status', 'active');

        $links = $user->doctor->patientLinks()
            ->when(in_array($status, ['active', 'ended'], true), fn($q) => $q->where('status', $status))
            ->with([
                'patient.user',
                'patient.gamification',
                'patient.activeTreatmentPlan',
                'patient.glucoseLogs' => fn($q) => $q
                    ->where('verification_status', '!=', 'rejected')
                    ->latest('logged_date')
                    ->latest('logged_time')
                    ->limit(1),
            ])
            ->latest('started_at')
            ->get();

        $patients = $links->map(function ($link) {
            $patient = $link->patient;
            if (! $patient) {
                return null;
            }
            $patient->setAttribute('care_status', $link->status);
            $patient->setAttribute('care_started_at', $link->started_at);
            $patient->setAttribute('latest_glucose', $patient->glucoseLogs->first());
            return $patient;
        })->filter()->values();

        return response()->json([
            'patients' => $patients,
            'quota' => $this->gate->doctorQuota($user),
        ]);
    }

    public function attach(Request $request): JsonResponse
    {
        $user = $request->user();
        $doctor = $user->doctor;

        $validated = $request->validate([
            'patient_id' => ['required', 'integer', 'exists:patients,id'],
        ]);

        $existing = DoctorPatient::where('doctor_id', $doctor->id)
            ->where('patient_id', $validated['patient_id'])
            ->first();

        if ($existing && $existing->status === 'active') {
            return response()->json([
                'message' => 'This patient is already under your active care.',
            ], 422);
        }

        if (! $this->gate->canAcceptPatient($user)) {
            return response()->json([
                'message' => 'You have reached the maximum number of active patients allowed on your current plan.',
                'upgrade_required' => true,
                'quota' => $this->gate->doctorQuota($user),
            ], 403);
        }

        if ($existing) {
            $existing->update([
                'status' => 'active',
                'started_at' => now(),
            ]);
            $link = $existing;
        } else {
            $link = DoctorPatient::create([
                'doctor_id' => $doctor->id,
                'patient_id' => $validated['patient_id'],
                'status' => 'active',
                'started_at' => now(),
            ]);
        }

        $link->load(['patient.user', 'patient.gamification']);

        return response()->json([
            'message' => 'Patient linked to your care list successfully.',
            'care_link' => $link,
            'quota' => $this->gate->doctorQuota($user),
        ], 201);
    }


    public function show(Request $request, Patient $patient): JsonResponse
    {
        if ($error = $this->ensureActivePatient($request, $patient)) {
            return $error;
        }

        $patient->load([
            'user',
            'gamification',
            'activeTreatmentPlan',
            'treatmentPlans' => fn($q) => $q->latest()->limit(5),
        ]);

        $glucoseLogs = $patient->glucoseLogs()
            ->where('verification_status', '!=', 'rejected')
            ->latest('logged_date')
            ->latest('logged_time')
            ->limit(25)
            ->get();

        $mealLogs = $patient->mealLogs()
            ->where('verification_status', '!=', 'rejected')
            ->latest('logged_date')
            ->latest('logged_time')
            ->limit(25)
            ->get();

        $insulinLogs = $patient->insulinLogs()
            ->where('verification_status', '!=', 'rejected')
            ->latest('logged_date')
            ->latest('logged_time')
            ->limit(25)
            ->get();

        return response()->json([
            'patient' => $patient,
            'logs' => [
                'glucose' => $glucoseLogs,
                'meals' => $mealLogs,
                'insulin' => $insulinLogs,
            ],
        ]);
    }

    public function endCare(Request $request, Patient $patient): JsonResponse
    {
        $link = DoctorPatient::where('doctor_id', $request->user()->doctor->id)
            ->where('patient_id', $patient->id)
            ->where('status', 'active')
            ->first();

        if (! $link) {
            return response()->json([
                'message' => 'Active care relationship not found for this patient.',
            ], 404);
        }

        $link->update(['status' => 'ended']);

        return response()->json([
            'message' => 'Care relationship ended successfully.',
            'quota' => $this->gate->doctorQuota($request->user()),
        ]);
    }

    public function storeTreatmentPlan(Request $request, Patient $patient): JsonResponse
    {
        if ($error = $this->ensureActivePatient($request, $patient)) {
            return $error;
        }

        $doctor = $request->user()->doctor;

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'instructions' => ['nullable', 'string', 'max:4000'],
            'daily_calorie_goal' => ['nullable', 'integer', 'min:500', 'max:6000'],
            'daily_carb_goal' => ['nullable', 'integer', 'min:20', 'max:800'],
            'insulin_regimen' => ['required', 'in:none,basal_only,premixed,basal_bolus'],
            'insulin_timing' => ['nullable', 'in:before_meal,after_meal'],
            'insulin_carb_ratio' => ['nullable', 'numeric', 'min:1', 'max:100'],
            'insulin_sensitivity_factor' => ['nullable', 'numeric', 'min:5', 'max:300'],
            'target_glucose' => ['nullable', 'numeric', 'min:70', 'max:200'],
            'basal_dose_units' => ['nullable', 'numeric', 'min:0', 'max:150'],
            'basal_time' => ['nullable', 'date_format:H:i'],
        ]);

        $plan = DB::transaction(function () use ($doctor, $patient, $validated) {
            TreatmentPlan::where('patient_id', $patient->id)
                ->where('is_active', true)
                ->update(['is_active' => false]);

            $plan = TreatmentPlan::create([
                'doctor_id' => $doctor->id,
                'patient_id' => $patient->id,
                'title' => $validated['title'],
                'instructions' => $validated['instructions'] ?? null,
                'daily_calorie_goal' => $validated['daily_calorie_goal'] ?? null,
                'daily_carb_goal' => $validated['daily_carb_goal'] ?? null,
                'insulin_regimen' => $validated['insulin_regimen'],
                'insulin_timing' => $validated['insulin_timing'] ?? null,
                'insulin_carb_ratio' => $validated['insulin_carb_ratio'] ?? null,
                'insulin_sensitivity_factor' => $validated['insulin_sensitivity_factor'] ?? null,
                'target_glucose' => $validated['target_glucose'] ?? null,
                'basal_dose_units' => $validated['basal_dose_units'] ?? null,
                'basal_time' => $validated['basal_time'] ?? null,
                'is_active' => true,
            ]);

            $patient->update([
                'daily_calorie_goal' => $plan->daily_calorie_goal,
                'daily_carb_goal' => $plan->daily_carb_goal,
                'insulin_regimen' => $plan->insulin_regimen,
                'insulin_timing' => $plan->insulin_timing,
                'insulin_carb_ratio' => $plan->insulin_carb_ratio,
                'insulin_sensitivity_factor' => $plan->insulin_sensitivity_factor,
                'target_glucose' => $plan->target_glucose,
                'basal_dose_units' => $plan->basal_dose_units,
                'basal_time' => $plan->basal_time,
            ]);

            return $plan;
        });

        return response()->json([
            'message' => 'Treatment plan saved and synced to patient profile.',
            'treatment_plan' => $plan,
            'patient' => $patient->fresh(),
        ], 201);
    }

    public function awardBonus(Request $request, Patient $patient): JsonResponse
    {
        if ($error = $this->ensureActivePatient($request, $patient)) {
            return $error;
        }

        if ($patient->ui_mode !== 'kids') {
            return response()->json([
                'message' => 'Doctor XP bonuses can only be sent to child accounts.',
            ], 422);
        }

        $validated = $request->validate([
            'points' => ['required', 'integer', 'min:5', 'max:500'],
            'message' => ['required', 'string', 'max:255'],
        ]);

        $tx = XpTransaction::create([
            'patient_id' => $patient->id,
            'awarded_by_user_id' => $request->user()->id,
            'source_type' => 'doctor_bonus',
            'source_id' => $request->user()->doctor->id,
            'points' => $validated['points'],
            'message' => $validated['message'],
            'is_claimed' => false,
        ]);

        return response()->json([
            'message' => 'Doctor XP gift sent! The child can now open it in their room.',
            'xp_transaction' => $tx,
        ], 201);
    }

    private function ensureActivePatient(Request $request, Patient $patient): ?JsonResponse
    {
        $isLinked = DoctorPatient::where('doctor_id', $request->user()->doctor->id)
            ->where('patient_id', $patient->id)
            ->where('status', 'active')
            ->exists();

        if (! $isLinked) {
            return response()->json([
                'message' => 'Forbidden. This patient is not in your active care list.',
            ], 403);
        }

        return null;
    }
}
