<?php

namespace App\Http\Controllers\Api\Guardian;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use App\Services\GamificationService;
use App\Services\SubscriptionGateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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

        $today = now()->toDateString();
        $todayMeals = $patient->mealLogs()->whereDate('logged_date', $today)->get();
        $latestGlucose = $patient->glucoseLogs()->latest('logged_date')->latest('logged_time')->first();
        $latestWeight = $patient->weightLogs()->latest('logged_date')->first();

        $criticalReadingsLast7Days = $patient->glucoseLogs()
            ->where('logged_date', '>=', now()->subDays(7)->toDateString())
            ->where(function ($q) {
                $q->where('reading_value', '<', 70)
                    ->orWhere('reading_value', '>', 250);
            })
            ->count();

        $patient->load([
            'user:id,name,is_active',
            'gamification',
            'activeTreatmentPlan',
        ]);

        return response()->json([
            'patient' => $patient,
            'today_summary' => [
                'date' => $today,
                'calories_consumed' => (int) $todayMeals->sum('calories'),
                'carbs_consumed' => round((float) $todayMeals->sum('carbs_grams'), 1),
                'meals_count' => $todayMeals->count(),
                'glucose_checks_count' => $patient->glucoseLogs()->whereDate('logged_date', $today)->count(),
                'insulin_doses_count' => $patient->insulinLogs()->whereDate('logged_date', $today)->count(),
            ],
            'latest_glucose' => $latestGlucose,
            'latest_weight' => $latestWeight,
            'critical_readings_7d' => $criticalReadingsLast7Days,
            'history_days_limit' => $this->gate->getLimit($request->user(), 'history_days', 14),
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
                ->when($cutoffDate, fn ($q) => $q->where('logged_date', '>=', $cutoffDate))
                ->latest('logged_date')
                ->latest('logged_time')
                ->paginate(20),

            'meals' => $patient->mealLogs()
                ->when($cutoffDate, fn ($q) => $q->where('logged_date', '>=', $cutoffDate))
                ->latest('logged_date')
                ->latest('logged_time')
                ->paginate(20),

            'insulin' => $patient->insulinLogs()
                ->when($cutoffDate, fn ($q) => $q->where('logged_date', '>=', $cutoffDate))
                ->latest('logged_date')
                ->latest('logged_time')
                ->paginate(20),

            'weight' => $patient->weightLogs()
                ->when($cutoffDate, fn ($q) => $q->where('logged_date', '>=', $cutoffDate))
                ->latest('logged_date')
                ->paginate(20),

            'xp' => $patient->xpTransactions()
                ->latest()
                ->paginate(20),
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