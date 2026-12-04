<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MealLog;
use App\Models\Patient;
use App\Models\User;
use App\Services\GamificationService;
use App\Services\GeminiAiService;
use App\Services\SubscriptionGateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class AiController extends Controller
{
    public function __construct(
        private GeminiAiService $ai,
        private SubscriptionGateService $gate,
        private GamificationService $gamification
    ) {}

    public function analyzeMeal(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'patient_id' => [$user->primary_role === 'guardian' ? 'required' : 'nullable', 'integer', 'exists:patients,id'],
            'meal_type' => ['required', 'in:breakfast,lunch,dinner,snack'],
            'food_text' => ['required_without:image', 'nullable', 'string', 'max:500'],
            'image' => ['required_without:food_text', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'language' => ['nullable', 'in:ar,en'],
            'auto_save' => ['nullable', 'boolean'],
        ]);

        if ($user->primary_role === 'guardian') {
            $patient = Patient::where('id', $validated['patient_id'])
                ->where('guardian_id', $user->id)
                ->first();

            if (! $patient) {
                return response()->json(['message' => 'Forbidden.'], 403);
            }
            $billingUser = $user;
        } else {
            $patient = $user->patient;
            if (! $patient) {
                return response()->json(['message' => 'Patient profile not found.'], 404);
            }
            $billingUser = $patient->guardian_id ? User::find($patient->guardian_id) : $user;
        }

        // فحص الحد اليومي لتحليل الوجبات بالذكاء الاصطناعي من SubscriptionGateService
        $dailyLimit = $billingUser
            ? $this->gate->getLimit($billingUser, 'max_daily_ai_meals', 3)
            : 3;

        $usedToday = $patient->mealLogs()
            ->whereDate('logged_date', now()->toDateString())
            ->whereNotNull('ai_advice')
            ->count();

        if ($dailyLimit !== null && $usedToday >= $dailyLimit) {
            return response()->json([
                'message' => "Daily AI meal analysis limit reached ({$dailyLimit}/day). Upgrade your plan for more.",
                'used_today' => $usedToday,
                'daily_limit' => $dailyLimit,
            ], 403);
        }

        $imageBase64 = null;
        $mimeType = null;
        $storedImageUrl = null;
        $inputSource = 'text';

        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $mimeType = $file->getMimeType();
            $imageBase64 = base64_encode(file_get_contents($file->getRealPath()));
            $path = $file->store('meals', 'public');
            $storedImageUrl = asset('storage/' . $path);
            $inputSource = 'image';
        }

        try {
            $analysis = $this->ai->analyzeMeal(
                $patient,
                $validated['meal_type'],
                $validated['food_text'] ?? null,
                $imageBase64,
                $mimeType,
                $validated['language'] ?? 'ar'
            );
        } catch (Throwable $e) {
            return response()->json([
                'message' => 'AI meal analysis is temporarily unavailable.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 502);
        }

        $mealLog = null;
        $xp = null;
        $autoSave = array_key_exists('auto_save', $validated) ? (bool) $validated['auto_save'] : true;

        if ($autoSave) {
            $mealLog = MealLog::create([
                'patient_id' => $patient->id,
                'meal_type' => $validated['meal_type'],
                'food_name' => $analysis['food_name'] ?? ($validated['food_text'] ?? 'Analyzed Meal'),
                'calories' => max(0, (int) ($analysis['calories'] ?? 0)),
                'carbs_grams' => max(0, round((float) ($analysis['carbs_grams'] ?? 0), 1)),
                'sugar_grams' => max(0, round((float) ($analysis['sugar_grams'] ?? 0), 1)),
                'glycemic_index' => isset($analysis['glycemic_index']) ? (int) $analysis['glycemic_index'] : null,
                'input_source' => $inputSource,
                'image_url' => $storedImageUrl,
                'ai_advice' => $analysis['ai_advice'] ?? null,
                'logged_date' => now()->toDateString(),
                'logged_time' => now()->format('H:i'),
            ]);

            $xp = $this->gamification->awardImmediate(
                $patient,
                'meal_log',
                GamificationService::XP_REWARDS['meal_log'],
                $mealLog->id,
                'AI analyzed meal: ' . $mealLog->food_name
            );
        }

        return response()->json([
            'message' => 'Meal analyzed successfully.',
            'analysis' => $analysis,
            'meal_log' => $mealLog,
            'gamification' => $xp,
            'quota' => [
                'used_today' => $autoSave ? $usedToday + 1 : $usedToday,
                'daily_limit' => $dailyLimit,
            ],
        ], $autoSave ? 201 : 200);
    }

    public function doctorPatientBrief(Request $request, Patient $patient): JsonResponse
    {
        $user = $request->user();
        $doctor = $user->doctor;

        if (! $this->gate->hasFeature($user, 'ai_brief')) {
            return response()->json([
                'message' => 'AI Patient Brief requires an upgraded Clinic plan.',
                'feature' => 'ai_brief',
            ], 403);
        }

        $isLinked = $patient->doctorLinks()
            ->where('doctor_id', $doctor->id)
            ->where('status', 'active')
            ->exists();

        if (! $isLinked) {
            return response()->json(['message' => 'Forbidden. Patient is not under your active care.'], 403);
        }

        $stats = $this->collectPatientStats($patient, 14);
        $language = $request->query('language', 'en');

        try {
            $brief = $this->ai->generateDoctorBrief($patient, $stats, $language);
        } catch (Throwable $e) {
            return response()->json([
                'message' => 'Failed to generate AI clinical brief.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 502);
        }

        return response()->json([
            'patient_id' => $patient->id,
            'period_days' => 14,
            'metrics' => $stats,
            'brief' => $brief,
        ]);
    }

    public function guardianWeeklySummary(Request $request, Patient $patient): JsonResponse
    {
        $user = $request->user();

        if ((int) $patient->guardian_id !== (int) $user->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        if (! $this->gate->hasFeature($user, 'weekly_ai_summary')) {
            return response()->json([
                'message' => 'Weekly AI Summary requires a Family Care subscription.',
                'feature' => 'weekly_ai_summary',
            ], 403);
        }

        $stats = $this->collectPatientStats($patient, 7);
        $language = $request->query('language', 'ar');

        try {
            $summary = $this->ai->generateGuardianWeeklySummary($patient, $stats, $language);
        } catch (Throwable $e) {
            return response()->json([
                'message' => 'Failed to generate weekly AI summary.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 502);
        }

        return response()->json([
            'patient_id' => $patient->id,
            'period_days' => 7,
            'metrics' => $stats,
            'weekly_summary' => $summary,
        ]);
    }

    private function collectPatientStats(Patient $patient, int $days): array
    {
        $since = now()->subDays($days)->toDateString();

        $glucose = $patient->glucoseLogs()->where('logged_date', '>=', $since)->get();
        $meals = $patient->mealLogs()->where('logged_date', '>=', $since)->get();
        $insulin = $patient->insulinLogs()->where('logged_date', '>=', $since)->get();

        return [
            'glucose_count' => $glucose->count(),
            'glucose_avg' => $glucose->count() ? round((float) $glucose->avg('reading_value'), 1) : null,
            'glucose_min' => $glucose->count() ? (float) $glucose->min('reading_value') : null,
            'glucose_max' => $glucose->count() ? (float) $glucose->max('reading_value') : null,
            'hypo_events_below_70' => $glucose->where('reading_value', '<', 70)->count(),
            'hyper_events_above_250' => $glucose->where('reading_value', '>', 250)->count(),
            'meals_count' => $meals->count(),
            'avg_meal_calories' => $meals->count() ? round((float) $meals->avg('calories'), 1) : null,
            'avg_meal_carbs' => $meals->count() ? round((float) $meals->avg('carbs_grams'), 1) : null,
            'insulin_doses_count' => $insulin->count(),
            'total_insulin_units' => round((float) $insulin->sum('units'), 1),
        ];
    }
}