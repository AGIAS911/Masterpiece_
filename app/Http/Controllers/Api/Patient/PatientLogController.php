<?php

namespace App\Http\Controllers\Api\Patient;

use App\Http\Controllers\Controller;
use App\Models\GlucoseLog;
use App\Models\InsulinLog;
use App\Models\MealLog;
use App\Models\Patient;
use App\Models\User;
use App\Models\WeightLog;
use App\Services\GamificationService;
use App\Services\SubscriptionGateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PatientLogController extends Controller
{
    public function __construct(
        private SubscriptionGateService $gate,
        private GamificationService $gamification
    ) {}

    public function dashboard(Request $request): JsonResponse
    {
        $patient = $this->resolvePatient($request);
        if (! $patient) {
            return response()->json(['message' => 'Patient profile not found.'], 404);
        }

        $today = now()->toDateString();

        $todayMeals = $patient->mealLogs()
            ->where('verification_status', '!=', 'rejected')
            ->whereDate('logged_date', $today)
            ->get();

        $latestGlucose = $patient->glucoseLogs()
            ->where('verification_status', '!=', 'rejected')
            ->latest('logged_date')
            ->latest('logged_time')
            ->first();

        $latestWeight = $patient->weightLogs()->latest('logged_date')->first();
        $activeTreatmentPlan = $patient->treatmentPlans()->where('is_active', true)->latest()->first();

        $patient->load(['user', 'gamification']);

        $unclaimedGifts = $patient->ui_mode === 'kids'
            ? $patient->xpTransactions()->where('source_type', 'doctor_bonus')->where('is_claimed', false)->count()
            : 0;

        return response()->json([
            'patient' => $patient,
            'active_treatment_plan' => $activeTreatmentPlan,
            'today_summary' => [
                'date' => $today,
                'calories_consumed' => (int) $todayMeals->sum('calories'),
                'carbs_consumed' => round((float) $todayMeals->sum('carbs_grams'), 1),
                'meals_count' => $todayMeals->count(),
                'glucose_checks_count' => $patient->glucoseLogs()
                    ->where('verification_status', '!=', 'rejected')
                    ->whereDate('logged_date', $today)
                    ->count(),
                'insulin_doses_count' => $patient->insulinLogs()
                    ->where('verification_status', '!=', 'rejected')
                    ->whereDate('logged_date', $today)
                    ->count(),
            ],
            'latest_glucose' => $latestGlucose,
            'latest_weight' => $latestWeight,
            'unclaimed_doctor_gifts' => $unclaimedGifts,
            'history_days_limit' => $this->historyDaysLimit($patient),
        ]);
    }

    public function glucoseIndex(Request $request): JsonResponse
    {
        $patient = $this->resolvePatient($request);
        if (! $patient) {
            return response()->json(['message' => 'Patient profile not found.'], 404);
        }

        $days = $this->historyDaysLimit($patient);

        $logs = $patient->glucoseLogs()
            ->where('verification_status', '!=', 'rejected')
            ->when($days !== null, fn ($q) => $q->where('logged_date', '>=', now()->subDays($days)->toDateString()))
            ->latest('logged_date')
            ->latest('logged_time')
            ->paginate(20);

        return response()->json($logs);
    }

    public function storeGlucose(Request $request): JsonResponse
    {
        $patient = $this->resolvePatient($request);
        if (! $patient) {
            return response()->json(['message' => 'Patient profile not found.'], 404);
        }

        $validated = $request->validate([
            'reading_value' => ['required', 'numeric', 'min:20', 'max:700'],
            'measurement_time' => ['required', 'string', 'max:50'],
            'logged_date' => ['nullable', 'date'],
            'logged_time' => ['nullable', 'date_format:H:i'],
        ]);

        $needsParentApproval = $this->needsParentApproval($patient);

        $log = GlucoseLog::create([
            'patient_id' => $patient->id,
            'reading_value' => $validated['reading_value'],
            'measurement_time' => $validated['measurement_time'],
            'verification_status' => $needsParentApproval ? 'pending' : 'approved',
            'logged_date' => $validated['logged_date'] ?? now()->toDateString(),
            'logged_time' => $validated['logged_time'] ?? now()->format('H:i'),
        ]);

        $value = (float) $log->reading_value;
        $status = match (true) {
            $value < 70 => 'low_critical',
            $value > 250 => 'high_critical',
            $value > 180 => 'elevated',
            default => 'in_range',
        };

        $xp = null;
        if (! $needsParentApproval) {
            $xp = $this->gamification->awardImmediate(
                $patient,
                'glucose_log',
                GamificationService::XP_REWARDS['glucose_log'],
                $log->id,
                'Logged blood glucose reading'
            );
        }

        return response()->json([
            'message' => $needsParentApproval
                ? 'Glucose reading saved! Waiting for parent confirmation.'
                : 'Glucose reading logged successfully.',
            'verification_status' => $log->verification_status,
            'log' => $log,
            'reading_status' => $status,
            'gamification' => $xp,
        ], 201);
    }

    public function mealIndex(Request $request): JsonResponse
    {
        $patient = $this->resolvePatient($request);
        if (! $patient) {
            return response()->json(['message' => 'Patient profile not found.'], 404);
        }

        $days = $this->historyDaysLimit($patient);

        $logs = $patient->mealLogs()
            ->where('verification_status', '!=', 'rejected')
            ->when($days !== null, fn ($q) => $q->where('logged_date', '>=', now()->subDays($days)->toDateString()))
            ->latest('logged_date')
            ->latest('logged_time')
            ->paginate(20);

        return response()->json($logs);
    }

    public function storeMeal(Request $request): JsonResponse
    {
        $patient = $this->resolvePatient($request);
        if (! $patient) {
            return response()->json(['message' => 'Patient profile not found.'], 404);
        }

        $validated = $request->validate([
            'meal_type' => ['required', 'in:breakfast,lunch,dinner,snack'],
            'food_name' => ['required', 'string', 'max:255'],
            'calories' => ['nullable', 'integer', 'min:0', 'max:5000'],
            'carbs_grams' => ['nullable', 'numeric', 'min:0', 'max:500'],
            'sugar_grams' => ['nullable', 'numeric', 'min:0', 'max:300'],
            'glycemic_index' => ['nullable', 'integer', 'min:0', 'max:120'],
            'input_source' => ['nullable', 'in:image,text,quick_list'],
            'image_url' => ['nullable', 'string', 'max:500'],
            'ai_advice' => ['nullable', 'string', 'max:2000'],
            'logged_date' => ['nullable', 'date'],
            'logged_time' => ['nullable', 'date_format:H:i'],
        ]);

        $needsParentApproval = $this->needsParentApproval($patient);

        $log = MealLog::create([
            'patient_id' => $patient->id,
            'meal_type' => $validated['meal_type'],
            'food_name' => $validated['food_name'],
            'calories' => $validated['calories'] ?? 0,
            'carbs_grams' => $validated['carbs_grams'] ?? 0,
            'sugar_grams' => $validated['sugar_grams'] ?? 0,
            'glycemic_index' => $validated['glycemic_index'] ?? null,
            'input_source' => $validated['input_source'] ?? 'text',
            'image_url' => $validated['image_url'] ?? null,
            'ai_advice' => $validated['ai_advice'] ?? null,
            'verification_status' => $needsParentApproval ? 'pending' : 'approved',
            'logged_date' => $validated['logged_date'] ?? now()->toDateString(),
            'logged_time' => $validated['logged_time'] ?? now()->format('H:i'),
        ]);

        $xp = null;
        if (! $needsParentApproval) {
            $xp = $this->gamification->awardImmediate(
                $patient,
                'meal_log',
                GamificationService::XP_REWARDS['meal_log'],
                $log->id,
                'Logged meal: ' . $log->food_name
            );
        }

        return response()->json([
            'message' => $needsParentApproval
                ? 'Meal saved! Waiting for parent confirmation.'
                : 'Meal logged successfully.',
            'verification_status' => $log->verification_status,
            'log' => $log,
            'gamification' => $xp,
        ], 201);
    }

    public function insulinIndex(Request $request): JsonResponse
    {
        $patient = $this->resolvePatient($request);
        if (! $patient) {
            return response()->json(['message' => 'Patient profile not found.'], 404);
        }

        $days = $this->historyDaysLimit($patient);

        $logs = $patient->insulinLogs()
            ->where('verification_status', '!=', 'rejected')
            ->when($days !== null, fn ($q) => $q->where('logged_date', '>=', now()->subDays($days)->toDateString()))
            ->latest('logged_date')
            ->latest('logged_time')
            ->paginate(20);

        return response()->json($logs);
    }

    public function storeInsulin(Request $request): JsonResponse
    {
        $patient = $this->resolvePatient($request);
        if (! $patient) {
            return response()->json(['message' => 'Patient profile not found.'], 404);
        }

        $validated = $request->validate([
            'insulin_type' => ['required', 'in:rapid,basal,premixed'],
            'units' => ['required', 'numeric', 'min:0.5', 'max:200'],
            'meal_log_id' => ['nullable', 'integer', 'exists:meal_logs,id'],
            'glucose_log_id' => ['nullable', 'integer', 'exists:glucose_logs,id'],
            'logged_date' => ['nullable', 'date'],
            'logged_time' => ['nullable', 'date_format:H:i'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $needsParentApproval = $this->needsParentApproval($patient);

        $log = InsulinLog::create([
            'patient_id' => $patient->id,
            'meal_log_id' => $validated['meal_log_id'] ?? null,
            'glucose_log_id' => $validated['glucose_log_id'] ?? null,
            'insulin_type' => $validated['insulin_type'],
            'units' => $validated['units'],
            'verification_status' => $needsParentApproval ? 'pending' : 'approved',
            'logged_date' => $validated['logged_date'] ?? now()->toDateString(),
            'logged_time' => $validated['logged_time'] ?? now()->format('H:i'),
            'notes' => $validated['notes'] ?? null,
        ]);

        $xp = null;
        if (! $needsParentApproval) {
            $xp = $this->gamification->awardImmediate(
                $patient,
                'insulin_log',
                GamificationService::XP_REWARDS['insulin_log'],
                $log->id,
                'Logged insulin dose'
            );
        }

        return response()->json([
            'message' => $needsParentApproval
                ? 'Insulin dose saved! Waiting for parent confirmation.'
                : 'Insulin dose logged successfully.',
            'verification_status' => $log->verification_status,
            'log' => $log,
            'gamification' => $xp,
        ], 201);
    }

    public function weightIndex(Request $request): JsonResponse
    {
        $patient = $this->resolvePatient($request);
        if (! $patient) {
            return response()->json(['message' => 'Patient profile not found.'], 404);
        }

        $days = $this->historyDaysLimit($patient);

        $logs = $patient->weightLogs()
            ->when($days !== null, fn ($q) => $q->where('logged_date', '>=', now()->subDays($days)->toDateString()))
            ->latest('logged_date')
            ->paginate(20);

        return response()->json($logs);
    }

    public function storeWeight(Request $request): JsonResponse
    {
        $patient = $this->resolvePatient($request);
        if (! $patient) {
            return response()->json(['message' => 'Patient profile not found.'], 404);
        }

        if ($patient->ui_mode === 'kids') {
            return response()->json(['message' => 'Weight logging is managed by parents or doctors.'], 403);
        }

        $validated = $request->validate([
            'weight' => ['required', 'numeric', 'min:5', 'max:300'],
            'logged_date' => ['nullable', 'date'],
        ]);

        $log = DB::transaction(function () use ($patient, $validated) {
            $log = WeightLog::create([
                'patient_id' => $patient->id,
                'weight' => $validated['weight'],
                'logged_date' => $validated['logged_date'] ?? now()->toDateString(),
            ]);

            $patient->update(['current_weight' => $validated['weight']]);

            return $log;
        });

        $xp = $this->gamification->awardImmediate(
            $patient,
            'weight_log',
            GamificationService::XP_REWARDS['weight_log'],
            $log->id,
            'Logged weight update'
        );

        return response()->json([
            'message' => 'Weight logged successfully.',
            'log' => $log,
            'gamification' => $xp,
        ], 201);
    }

    private function needsParentApproval(Patient $patient): bool
    {
        return $patient->ui_mode === 'kids' && ! empty($patient->guardian_id);
    }

    private function resolvePatient(Request $request): ?Patient
    {
        return $request->user()?->patient;
    }

    private function historyDaysLimit(Patient $patient): ?int
    {
        $billingUser = $patient->guardian_id
            ? User::find($patient->guardian_id)
            : $patient->user;

        if (! $billingUser) {
            return 14;
        }

        return $this->gate->getLimit($billingUser, 'history_days', 14);
    }
}