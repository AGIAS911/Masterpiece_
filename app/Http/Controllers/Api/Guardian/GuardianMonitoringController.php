<?php

namespace App\Http\Controllers\Api\Guardian;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\User;
use App\Services\GamificationService;
use App\Services\SubscriptionGateService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class GuardianMonitoringController extends Controller
{
    public function __construct(
        private SubscriptionGateService $gate,
        private GamificationService $gamification
    ) {}

    public function overview(Request $request, Patient $patient): JsonResponse
    {
        if ($error = $this->ensureGuardianOwns($request, $patient)) {
            return $error;
        }

        $guardian = $request->user();
        $today = now()->toDateString();
        $daysLimit = $this->gate->getLimit($guardian, 'history_days', 14);
        $cutoffDate = $daysLimit !== null ? now()->subDays($daysLimit)->toDateString() : null;
        $alertsEnabled = $this->hasFamilyCareFeature($guardian, 'critical_alerts');
        $aiEnabled = $this->hasFamilyCareFeature($guardian, 'weekly_ai_summary');

        $todayMeals = $patient->mealLogs()
            ->where('verification_status', '!=', 'rejected')
            ->whereDate('logged_date', $today)
            ->get();

        $todayInsulin = $patient->insulinLogs()
            ->where('verification_status', '!=', 'rejected')
            ->whereDate('logged_date', $today)
            ->get();

        $latestGlucose = $patient->glucoseLogs()
            ->where('verification_status', '!=', 'rejected')
            ->latest('logged_date')
            ->latest('logged_time')
            ->first();

        $latestWeight = $patient->weightLogs()
            ->latest('logged_date')
            ->first();

        $patient->load([
            'user:id,name,is_active',
            'gamification',
            'activeTreatmentPlan',
            'treatmentPlans' => fn ($q) => $q->latest()->limit(10),
        ]);

        $planDoctorIds = $patient->treatmentPlans->pluck('doctor_id')->filter()->unique()->values();
        $planDoctors = $planDoctorIds->isNotEmpty()
            ? Doctor::with('user:id,name,phone_number')
                ->whereIn('id', $planDoctorIds)
                ->get()
                ->keyBy('id')
            : collect();

        $treatmentPlans = $patient->treatmentPlans->map(function ($plan) use ($planDoctors) {
            $doc = $planDoctors->get($plan->doctor_id);
            $arr = $plan->toArray();
            $arr['doctor_name'] = $doc?->user?->name;
            $arr['doctor_specialization'] = $doc?->specialization;
            return $arr;
        })->values();

        $activePlan = $treatmentPlans->firstWhere('is_active', true);

        $activeDoctorLink = $patient->doctorLinks()
            ->where('status', 'active')
            ->with('doctor.user:id,name,phone_number,email')
            ->latest('started_at')
            ->first();

        $glucoseLogs = $patient->glucoseLogs()
            ->where('verification_status', '!=', 'rejected')
            ->when($cutoffDate, fn ($q) => $q->where('logged_date', '>=', $cutoffDate))
            ->latest('logged_date')
            ->latest('logged_time')
            ->limit(60)
            ->get();

        $mealLogs = $patient->mealLogs()
            ->where('verification_status', '!=', 'rejected')
            ->when($cutoffDate, fn ($q) => $q->where('logged_date', '>=', $cutoffDate))
            ->latest('logged_date')
            ->latest('logged_time')
            ->limit(60)
            ->get();

        $insulinLogs = $patient->insulinLogs()
            ->where('verification_status', '!=', 'rejected')
            ->when($cutoffDate, fn ($q) => $q->where('logged_date', '>=', $cutoffDate))
            ->latest('logged_date')
            ->latest('logged_time')
            ->limit(60)
            ->get();

        $dailyTimeline = $this->buildDailyTimeline($glucoseLogs, $mealLogs, $insulinLogs);
        $childAlerts = $alertsEnabled ? $this->evaluateChildAlerts($patient) : [];

        return response()->json([
            'patient' => $patient,
            'active_doctor' => $activeDoctorLink?->doctor,
            'active_treatment_plan' => $activePlan,
            'treatment_plans' => $treatmentPlans,
            'today_summary' => [
                'date' => $today,
                'calories_consumed' => (int) $todayMeals->sum('calories'),
                'carbs_consumed' => round((float) $todayMeals->sum('carbs_grams'), 1),
                'meals_count' => $todayMeals->count(),
                'glucose_checks_count' => $patient->glucoseLogs()
                    ->where('verification_status', '!=', 'rejected')
                    ->whereDate('logged_date', $today)
                    ->count(),
                'insulin_doses_count' => $todayInsulin->count(),
                'insulin_units_today' => round((float) $todayInsulin->sum('units'), 1),
            ],
            'latest_glucose' => $latestGlucose,
            'latest_weight' => $latestWeight,
            'daily_timeline' => $dailyTimeline,
            'alerts_enabled' => $alertsEnabled,
            'ai_enabled' => $aiEnabled,
            'child_alerts' => $childAlerts,
            'history_days_limit' => $daysLimit,
        ]);
    }

    public function logs(Request $request, Patient $patient): JsonResponse
    {
        if ($error = $this->ensureGuardianOwns($request, $patient)) {
            return $error;
        }

        $validated = $request->validate([
            'type' => ['required', 'in:glucose,meals,insulin,weight,xp'],
        ]);

        $days = $this->gate->getLimit($request->user(), 'history_days', 14);
        $cutoffDate = $days !== null ? now()->subDays($days)->toDateString() : null;

        $logs = match ($validated['type']) {
            'glucose' => $patient->glucoseLogs()
                ->where('verification_status', '!=', 'rejected')
                ->when($cutoffDate, fn ($q) => $q->where('logged_date', '>=', $cutoffDate))
                ->latest('logged_date')
                ->latest('logged_time')
                ->paginate(30),

            'meals' => $patient->mealLogs()
                ->where('verification_status', '!=', 'rejected')
                ->when($cutoffDate, fn ($q) => $q->where('logged_date', '>=', $cutoffDate))
                ->latest('logged_date')
                ->latest('logged_time')
                ->paginate(30),

            'insulin' => $patient->insulinLogs()
                ->where('verification_status', '!=', 'rejected')
                ->when($cutoffDate, fn ($q) => $q->where('logged_date', '>=', $cutoffDate))
                ->latest('logged_date')
                ->latest('logged_time')
                ->paginate(30),

            'weight' => $patient->weightLogs()
                ->when($cutoffDate, fn ($q) => $q->where('logged_date', '>=', $cutoffDate))
                ->latest('logged_date')
                ->paginate(30),

            'xp' => $patient->xpTransactions()
                ->latest()
                ->paginate(25),
        };

        return response()->json([
            'type' => $validated['type'],
            'history_days_limit' => $days,
            'logs' => $logs,
        ]);
    }

    public function deductXp(Request $request, Patient $patient): JsonResponse
    {
        if ($error = $this->ensureGuardianOwns($request, $patient)) {
            return $error;
        }

        if ($patient->ui_mode !== 'kids') {
            return response()->json([
                'message' => 'XP deductions are only available for kids mode accounts.',
            ], 422);
        }

        $validated = $request->validate([
            'points' => ['required', 'integer', 'min:5', 'max:200'],
            'message' => ['required', 'string', 'max:255'],
        ]);

        $result = $this->gamification->deductXp(
            $patient,
            (int) $validated['points'],
            $validated['message'],
            $request->user()->id
        );

        return response()->json([
            'message' => 'XP deduction applied successfully.',
            'gamification' => $result,
        ], 201);
    }

    private function hasFamilyCareFeature(User $guardian, string $feature): bool
    {
        if ($this->gate->hasFeature($guardian, $feature)) {
            return true;
        }

        $active = $guardian->activeSubscription()->with('plan')->first();

        return $active !== null && (float) ($active->plan?->price ?? 0) > 0;
    }

    private function evaluateChildAlerts(Patient $patient): array
    {
        $since48h = now()->subDays(2)->toDateString();
        $since24h = now()->subDay()->toDateString();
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
                'severity' => 'critical',
                'title' => 'Low Blood Sugar Alert (< 70 mg/dL)',
                'detail' => "{$hypo->reading_value} mg/dL ({$hypo->measurement_time})",
                'logged_date' => Carbon::parse($hypo->logged_date)->toDateString(),
                'logged_time' => substr((string) $hypo->logged_time, 0, 5),
            ];
        }

        $hyper = $recentGlucose->first(fn ($g) => (float) $g->reading_value > 250);
        if ($hyper) {
            $alerts[] = [
                'severity' => 'critical',
                'title' => 'High Blood Sugar Alert (> 250 mg/dL)',
                'detail' => "{$hyper->reading_value} mg/dL ({$hyper->measurement_time})",
                'logged_date' => Carbon::parse($hyper->logged_date)->toDateString(),
                'logged_time' => substr((string) $hyper->logged_time, 0, 5),
            ];
        }

        $elevatedCount = $recentGlucose->filter(fn ($g) => (float) $g->reading_value > 180)->count();
        if (! $hyper && $elevatedCount >= 3) {
            $alerts[] = [
                'severity' => 'warning',
                'title' => 'Repeated High Readings',
                'detail' => "{$elevatedCount} readings above 180 mg/dL in the past 48 hours",
                'logged_date' => Carbon::parse($recentGlucose->first()->logged_date)->toDateString(),
                'logged_time' => substr((string) $recentGlucose->first()->logged_time, 0, 5),
            ];
        }

        if ($recentGlucose->isEmpty()) {
            $alerts[] = [
                'severity' => 'warning',
                'title' => 'No Glucose Logs (48h)',
                'detail' => 'No blood glucose checks recorded in the past 48 hours',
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
                    'severity' => 'warning',
                    'title' => 'Basal Insulin Not Logged',
                    'detail' => 'No basal insulin dose logged in the past 24 hours',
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

    private function ensureGuardianOwns(Request $request, Patient $patient): ?JsonResponse
    {
        if ((int) $patient->guardian_id !== (int) $request->user()->id) {
            return response()->json([
                'message' => 'Forbidden. You do not have access to this dependent.',
            ], 403);
        }

        return null;
    }
}