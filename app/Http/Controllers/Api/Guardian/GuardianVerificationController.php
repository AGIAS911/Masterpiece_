<?php

namespace App\Http\Controllers\Api\Guardian;
use App\Http\Controllers\Controller;
use App\Models\GlucoseLog;
use App\Models\InsulinLog;
use App\Models\MealLog;
use App\Models\Patient;
use App\Services\GamificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GuardianVerificationController extends Controller
{
    public function __construct(private GamificationService $gamification) {}

    public function pending(Request $request): JsonResponse
    {
        $guardian = $request->user();

        $dependents = Patient::with('user:id,name')
            ->where('guardian_id', $guardian->id)
            ->get()
            ->keyBy('id');

        $patientIds = $dependents->keys()->all();

        if (empty($patientIds)) {
            return response()->json(['items' => []]);
        }

        $glucose = GlucoseLog::whereIn('patient_id', $patientIds)
            ->where('verification_status', 'pending')
            ->latest('id')
            ->get()
            ->map(function ($log) use ($dependents) {
                $patient = $dependents->get($log->patient_id);
                return [
                    'id' => $log->id,
                    'type' => 'glucose',
                    'patient_id' => $log->patient_id,
                    'child_name' => $patient?->user?->name ?? 'Child',
                    'title' => "Blood Glucose: {$log->reading_value} mg/dL",
                    'subtitle' => str_replace('_', ' ', (string) $log->measurement_time),
                    'xp_value' => GamificationService::XP_REWARDS['glucose_log'] ?? 15,
                    'logged_date' => $log->logged_date,
                    'logged_time' => $log->logged_time,
                    'created_at' => $log->created_at,
                ];
            });

        $insulin = InsulinLog::whereIn('patient_id', $patientIds)
            ->where('verification_status', 'pending')
            ->latest('id')
            ->get()
            ->map(function ($log) use ($dependents) {
                $patient = $dependents->get($log->patient_id);
                return [
                    'id' => $log->id,
                    'type' => 'insulin',
                    'patient_id' => $log->patient_id,
                    'child_name' => $patient?->user?->name ?? 'Child',
                    'title' => "Insulin: {$log->units} units ({$log->insulin_type})",
                    'subtitle' => $log->notes ?: 'Insulin dose',
                    'xp_value' => GamificationService::XP_REWARDS['insulin_log'] ?? 15,
                    'logged_date' => $log->logged_date,
                    'logged_time' => $log->logged_time,
                    'created_at' => $log->created_at,
                ];
            });

        $meals = MealLog::whereIn('patient_id', $patientIds)
            ->where('verification_status', 'pending')
            ->latest('id')
            ->get()
            ->map(function ($log) use ($dependents) {
                $patient = $dependents->get($log->patient_id);
                return [
                    'id' => $log->id,
                    'type' => 'meal',
                    'patient_id' => $log->patient_id,
                    'child_name' => $patient?->user?->name ?? 'Child',
                    'title' => "{$log->food_name} ({$log->calories} kcal)",
                    'subtitle' => ucfirst((string) $log->meal_type) . " • {$log->carbs_grams}g carbs",
                    'xp_value' => GamificationService::XP_REWARDS['meal_log'] ?? 10,
                    'logged_date' => $log->logged_date,
                    'logged_time' => $log->logged_time,
                    'created_at' => $log->created_at,
                ];
            });

        $items = $glucose->concat($insulin)->concat($meals)
            ->sortByDesc('created_at')
            ->values();

        return response()->json(['items' => $items]);
    }

    public function verify(Request $request, string $type, int $id): JsonResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'in:approve,reject'],
        ]);

        $map = [
            'glucose' => [
                'model' => GlucoseLog::class,
                'source_type' => 'glucose_log',
                'xp' => GamificationService::XP_REWARDS['glucose_log'] ?? 15,
                'label' => 'Verified blood glucose reading',
            ],
            'insulin' => [
                'model' => InsulinLog::class,
                'source_type' => 'insulin_log',
                'xp' => GamificationService::XP_REWARDS['insulin_log'] ?? 15,
                'label' => 'Verified insulin dose',
            ],
            'meal' => [
                'model' => MealLog::class,
                'source_type' => 'meal_log',
                'xp' => GamificationService::XP_REWARDS['meal_log'] ?? 10,
                'label' => 'Verified meal log',
            ],
        ];

        if (! isset($map[$type])) {
            return response()->json(['message' => 'Invalid log type.'], 422);
        }

        $config = $map[$type];
        $log = $config['model']::find($id);

        if (! $log) {
            return response()->json(['message' => 'Log not found.'], 404);
        }

        $guardian = $request->user();
        $patient = Patient::where('id', $log->patient_id)
            ->where('guardian_id', $guardian->id)
            ->first();

        if (! $patient) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        if ($log->verification_status !== 'pending') {
            return response()->json(['message' => 'This log has already been reviewed.'], 409);
        }

        $status = $validated['action'] === 'approve' ? 'approved' : 'rejected';

        $log->update([
            'verification_status' => $status,
            'verified_by' => $guardian->id,
            'verified_at' => now(),
        ]);

        $gamificationResult = null;

        if ($status === 'approved') {
            $gamificationResult = $this->gamification->awardImmediate(
                $patient,
                $config['source_type'],
                $config['xp'],
                $log->id,
                $config['label']
            );
        } else {
            $gamificationResult = $this->gamification->deductSilently(
                $patient,
                $guardian->id,
                $config['xp'],
                $log->id
            );
        }

        return response()->json([
            'message' => $status === 'approved'
                ? 'Reading approved and XP awarded to your child.'
                : 'Reading rejected and XP adjusted silently.',
            'verification_status' => $status,
            'gamification' => $gamificationResult,
        ]);
    }
}