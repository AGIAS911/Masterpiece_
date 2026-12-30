<?php

namespace App\Http\Controllers\Api\Doctor;

use App\Http\Controllers\Controller;
use App\Models\DoctorPatient;
use App\Models\Patient;
use App\Models\TreatmentPlan;
use App\Models\User;
use App\Models\XpTransaction;
use App\Services\SubscriptionGateService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DoctorPatientController extends Controller
{
    public function __construct(
        private SubscriptionGateService $gate
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $status = $request->query('status', 'active');
        $radarEnabled = $this->gate->hasFeature($user, 'critical_radar');

        $links = $user->doctor->patientLinks()
            ->when(in_array($status, ['active', 'ended'], true), fn ($q) => $q->where('status', $status))
            ->with([
                'patient.user',
                'patient.gamification',
                'patient.activeTreatmentPlan',
                'patient.glucoseLogs' => fn ($q) => $q
                    ->where('verification_status', '!=', 'rejected')
                    ->latest('logged_date')
                    ->latest('logged_time')
                    ->limit(1),
            ])
            ->latest('started_at')
            ->get();

        $guardianIds = $links->pluck('patient.guardian_id')->filter()->unique()->values();
        $guardians = $guardianIds->isNotEmpty()
            ? User::whereIn('id', $guardianIds)->get(['id', 'name', 'phone_number', 'email'])->keyBy('id')
            : collect();

        $patients = $links->map(function ($link) use ($guardians) {
            $patient = $link->patient;
            if (! $patient) {
                return null;
            }
            $patient->setAttribute('care_status', $link->status);
            $patient->setAttribute('care_started_at', $link->started_at);
            $patient->setAttribute('latest_glucose', $patient->glucoseLogs->first());
            $patient->setAttribute('guardian', $guardians->get($patient->guardian_id));
            $patient->setAttribute('age', $patient->date_of_birth ? Carbon::parse($patient->date_of_birth)->age : null);
            return $patient;
        })->filter()->values();

        $criticalAlerts = $radarEnabled
            ? $this->collectCriticalAlerts($patients)
            : [];

        return response()->json([
            'patients' => $patients,
            'quota' => $this->gate->doctorQuota($user),
            'radar_enabled' => $radarEnabled,
            'critical_alerts' => $criticalAlerts,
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

        $user = $request->user();
        $radarEnabled = $this->gate->hasFeature($user, 'critical_radar');

        $patient->load([
            'user',
            'gamification',
            'activeTreatmentPlan',
            'treatmentPlans' => fn ($q) => $q->latest()->limit(10),
        ]);

        $guardian = $patient->guardian_id
            ? User::select('id', 'name', 'phone_number', 'email')->find($patient->guardian_id)
            : null;

        $patient->setAttribute('guardian', $guardian);
        $patient->setAttribute('age', $patient->date_of_birth ? Carbon::parse($patient->date_of_birth)->age : null);

        $glucoseLogs = $patient->glucoseLogs()
            ->where('verification_status', '!=', 'rejected')
            ->latest('logged_date')
            ->latest('logged_time')
            ->limit(50)
            ->get();

        $mealLogs = $patient->mealLogs()
            ->where('verification_status', '!=', 'rejected')
            ->latest('logged_date')
            ->latest('logged_time')
            ->limit(50)
            ->get();

        $insulinLogs = $patient->insulinLogs()
            ->where('verification_status', '!=', 'rejected')
            ->latest('logged_date')
            ->latest('logged_time')
            ->limit(50)
            ->get();

        $weightLogs = Schema::hasTable('weight_logs')
            ? DB::table('weight_logs')
                ->where('patient_id', $patient->id)
                ->orderByDesc('logged_date')
                ->orderByDesc('id')
                ->limit(20)
                ->get()
            : collect();

        $dailyTimeline = $this->buildDailyTimeline($glucoseLogs, $mealLogs, $insulinLogs);
        $patientAlerts = $radarEnabled
            ? $this->evaluatePatientAlerts($patient)
            : [];

        return response()->json([
            'patient' => $patient,
            'logs' => [
                'glucose' => $glucoseLogs,
                'meals' => $mealLogs,
                'insulin' => $insulinLogs,
                'weight' => $weightLogs,
            ],
            'daily_timeline' => $dailyTimeline,
            'radar_enabled' => $radarEnabled,
            'patient_alerts' => $patientAlerts,
        ]);
    }

    public function updateClinicalProfile(Request $request, Patient $patient): JsonResponse
    {
        if ($error = $this->ensureActivePatient($request, $patient)) {
            return $error;
        }

        $validated = $request->validate([
            'diabetes_type' => ['sometimes', 'in:type1,type2'],
            'hba1c_latest' => ['nullable', 'numeric', 'min:3', 'max:20'],
            'height_cm' => ['nullable', 'numeric', 'min:50', 'max:220'],
            'current_weight' => ['nullable', 'numeric', 'min:8', 'max:200'],
            'target_weight' => ['nullable', 'numeric', 'min:8', 'max:200'],
        ]);

        DB::transaction(function () use ($patient, $validated) {
            $patient->update($validated);

            if (
                array_key_exists('current_weight', $validated)
                && $validated['current_weight'] !== null
                && Schema::hasTable('weight_logs')
            ) {
                $today = now()->toDateString();
                $existing = DB::table('weight_logs')
                    ->where('patient_id', $patient->id)
                    ->where('logged_date', $today)
                    ->first();

                if ($existing) {
                    DB::table('weight_logs')
                        ->where('id', $existing->id)
                        ->update([
                            'weight' => $validated['current_weight'],
                            'updated_at' => now(),
                        ]);
                } else {
                    DB::table('weight_logs')->insert([
                        'patient_id' => $patient->id,
                        'weight' => $validated['current_weight'],
                        'logged_date' => $today,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        });

        return response()->json([
            'message' => 'Clinical profile updated successfully.',
            'patient' => $patient->fresh(['user', 'gamification', 'activeTreatmentPlan']),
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

    private function collectCriticalAlerts(Collection $patients): array
    {
        $allAlerts = [];

        foreach ($patients as $patient) {
            foreach ($this->evaluatePatientAlerts($patient) as $alert) {
                $allAlerts[] = $alert;
            }
        }

        usort($allAlerts, function (array $a, array $b) {
            $rank = ['critical' => 0, 'warning' => 1];
            return ($rank[$a['severity']] ?? 2) <=> ($rank[$b['severity']] ?? 2);
        });

        return $allAlerts;
    }

    private function evaluatePatientAlerts(Patient $patient): array
    {
        $since48h = now()->subDays(2)->toDateString();
        $since24h = now()->subDay()->toDateString();
        $patientName = $patient->user?->name ?? 'Patient';
        $alerts = [];

        $recentGlucose = $patient->glucoseLogs()
            ->where('verification_status', '!=', 'rejected')
            ->where('logged_date', '>=', $since48h)
            ->orderByDesc('logged_date')
            ->orderByDesc('logged_time')
            ->get();

        $hypo = $recentGlucose->first(fn ($g) => (float) $g->reading_value < 70);
        if ($hypo) {
            $alerts[] = [
                'patient_id' => $patient->id,
                'patient_name' => $patientName,
                'severity' => 'critical',
                'code' => 'hypoglycemia',
                'title' => 'Hypoglycemia (< 70 mg/dL)',
                'detail' => "{$hypo->reading_value} mg/dL ({$hypo->measurement_time})",
                'logged_date' => Carbon::parse($hypo->logged_date)->toDateString(),
                'logged_time' => substr((string) $hypo->logged_time, 0, 5),
            ];
        }

        $hyper = $recentGlucose->first(fn ($g) => (float) $g->reading_value > 250);
        if ($hyper) {
            $alerts[] = [
                'patient_id' => $patient->id,
                'patient_name' => $patientName,
                'severity' => 'critical',
                'code' => 'hyperglycemia',
                'title' => 'Severe Hyperglycemia (> 250 mg/dL)',
                'detail' => "{$hyper->reading_value} mg/dL ({$hyper->measurement_time})",
                'logged_date' => Carbon::parse($hyper->logged_date)->toDateString(),
                'logged_time' => substr((string) $hyper->logged_time, 0, 5),
            ];
        }

        $elevatedCount = $recentGlucose->filter(fn ($g) => (float) $g->reading_value > 180)->count();
        if (! $hyper && $elevatedCount >= 3) {
            $alerts[] = [
                'patient_id' => $patient->id,
                'patient_name' => $patientName,
                'severity' => 'warning',
                'code' => 'repeated_highs',
                'title' => 'Repeated High Glucose',
                'detail' => "{$elevatedCount} readings above 180 mg/dL in last 48h",
                'logged_date' => Carbon::parse($recentGlucose->first()->logged_date)->toDateString(),
                'logged_time' => substr((string) $recentGlucose->first()->logged_time, 0, 5),
            ];
        }

        if ($recentGlucose->isEmpty()) {
            $alerts[] = [
                'patient_id' => $patient->id,
                'patient_name' => $patientName,
                'severity' => 'warning',
                'code' => 'missing_glucose',
                'title' => 'No Recent Glucose Logs',
                'detail' => 'No glucose readings recorded in the past 48 hours',
                'logged_date' => '',
                'logged_time' => '',
            ];
        }

        if (in_array($patient->insulin_regimen, ['basal_only', 'basal_bolus'], true)) {
            $hasBasal = $patient->insulinLogs()
                ->where('verification_status', '!=', 'rejected')
                ->where('insulin_type', 'basal')
                ->where('logged_date', '>=', $since24h)
                ->exists();

            if (! $hasBasal) {
                $alerts[] = [
                    'patient_id' => $patient->id,
                    'patient_name' => $patientName,
                    'severity' => 'warning',
                    'code' => 'missing_basal',
                    'title' => 'Missing Basal Insulin',
                    'detail' => 'No basal insulin logged in the past 24 hours',
                    'logged_date' => '',
                    'logged_time' => '',
                ];
            }
        }

        return $alerts;
    }

    private function buildDailyTimeline(Collection $glucoseLogs, Collection $mealLogs, Collection $insulinLogs): array
    {
        $byDate = [];

        foreach ($glucoseLogs as $g) {
            $date = Carbon::parse($g->logged_date)->toDateString();
            $byDate[$date]['events'][] = [
                'type' => 'glucose',
                'time' => substr((string) $g->logged_time, 0, 5),
                'reading_value' => (float) $g->reading_value,
                'measurement_time' => $g->measurement_time,
                'verification_status' => $g->verification_status,
                'notes' => $g->notes,
            ];
            $byDate[$date]['glucose_values'][] = (float) $g->reading_value;
        }

        foreach ($mealLogs as $m) {
            $date = Carbon::parse($m->logged_date)->toDateString();
            $byDate[$date]['events'][] = [
                'type' => 'meal',
                'time' => substr((string) $m->logged_time, 0, 5),
                'meal_type' => $m->meal_type,
                'food_name' => $m->food_name,
                'calories' => (int) ($m->calories ?? 0),
                'carbs_grams' => (float) ($m->carbs_grams ?? 0),
                'sugar_grams' => (float) ($m->sugar_grams ?? 0),
                'verification_status' => $m->verification_status,
            ];
            $byDate[$date]['total_carbs'] = ($byDate[$date]['total_carbs'] ?? 0) + (float) ($m->carbs_grams ?? 0);
            $byDate[$date]['total_calories'] = ($byDate[$date]['total_calories'] ?? 0) + (int) ($m->calories ?? 0);
            $byDate[$date]['meals_count'] = ($byDate[$date]['meals_count'] ?? 0) + 1;
        }

        foreach ($insulinLogs as $i) {
            $date = Carbon::parse($i->logged_date)->toDateString();
            $byDate[$date]['events'][] = [
                'type' => 'insulin',
                'time' => substr((string) $i->logged_time, 0, 5),
                'insulin_type' => $i->insulin_type,
                'units' => (float) $i->units,
                'notes' => $i->notes,
                'verification_status' => $i->verification_status,
            ];
            $byDate[$date]['total_insulin'] = ($byDate[$date]['total_insulin'] ?? 0) + (float) $i->units;
            $byDate[$date]['insulin_count'] = ($byDate[$date]['insulin_count'] ?? 0) + 1;
        }

        krsort($byDate);

        $timeline = [];
        foreach (array_slice($byDate, 0, 14, true) as $date => $bucket) {
            $events = $bucket['events'] ?? [];
            usort($events, fn (array $a, array $b) => strcmp($a['time'], $b['time']));

            $vals = $bucket['glucose_values'] ?? [];
            $timeline[] = [
                'date' => $date,
                'summary' => [
                    'glucose_count' => count($vals),
                    'avg_glucose' => count($vals) ? round(array_sum($vals) / count($vals), 1) : null,
                    'hypo_count' => count(array_filter($vals, fn ($v) => $v < 70)),
                    'hyper_count' => count(array_filter($vals, fn ($v) => $v > 250)),
                    'meals_count' => $bucket['meals_count'] ?? 0,
                    'total_carbs' => round($bucket['total_carbs'] ?? 0, 1),
                    'total_calories' => $bucket['total_calories'] ?? 0,
                    'insulin_count' => $bucket['insulin_count'] ?? 0,
                    'total_insulin' => round($bucket['total_insulin'] ?? 0, 1),
                ],
                'events' => $events,
            ];
        }

        return $timeline;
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