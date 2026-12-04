<?php

namespace App\Http\Controllers\Api\Patient;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use App\Models\XpTransaction;
use App\Services\GamificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class KidsGamificationController extends Controller
{
    public function __construct(
        private GamificationService $gamification
    ) {}

    public function show(Request $request): JsonResponse
    {
        $patient = $this->resolveKidPatient($request);
        if (! $patient) {
            return response()->json(['message' => 'Gamification is only available for kids mode accounts.'], 403);
        }

        $profile = $this->gamification->getOrCreateProfile($patient);

        $unclaimedGifts = $patient->xpTransactions()
            ->where('source_type', 'doctor_bonus')
            ->where('is_claimed', false)
            ->latest()
            ->get();

        $recentTransactions = $patient->xpTransactions()
            ->latest()
            ->limit(20)
            ->get();

        $nextLevelXp = $profile->current_level * GamificationService::XP_PER_LEVEL;

        return response()->json([
            'gamification' => $profile,
            'xp_to_next_level' => max(0, $nextLevelXp - $profile->total_xp),
            'unclaimed_gifts' => $unclaimedGifts,
            'recent_transactions' => $recentTransactions,
        ]);
    }

    public function claimGift(Request $request, XpTransaction $xpTransaction): JsonResponse
    {
        $patient = $this->resolveKidPatient($request);
        if (! $patient) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        if ((int) $xpTransaction->patient_id !== (int) $patient->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        if ($xpTransaction->is_claimed) {
            return response()->json(['message' => 'This gift has already been opened.'], 422);
        }

        $result = $this->gamification->claimGift($patient, $xpTransaction);

        return response()->json([
            'message' => 'Gift opened! XP added to your hero.',
            'result' => $result,
        ]);
    }

    public function submitGameScore(Request $request): JsonResponse
    {
        $patient = $this->resolveKidPatient($request);
        if (! $patient) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $validated = $request->validate([
            'score' => ['required', 'integer', 'min:0', 'max:100000'],
        ]);

        $profile = $this->gamification->getOrCreateProfile($patient);
        $isNewHighScore = $validated['score'] > $profile->game_high_score;

        if ($isNewHighScore) {
            $profile->update(['game_high_score' => $validated['score']]);
        }

        $xpPoints = min(40, max(5, (int) floor($validated['score'] / 25)));

        $xp = $this->gamification->awardImmediate(
            $patient,
            'game',
            $xpPoints,
            null,
            'Mini-game completed with score ' . $validated['score']
        );

        return response()->json([
            'message' => $isNewHighScore ? 'New High Score!' : 'Game score recorded.',
            'is_new_high_score' => $isNewHighScore,
            'game_high_score' => $profile->fresh()->game_high_score,
            'gamification' => $xp,
        ]);
    }

    public function updateAvatar(Request $request): JsonResponse
    {
        $patient = $this->resolveKidPatient($request);
        if (! $patient) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $validated = $request->validate([
            'ai_avatar_url' => ['required', 'string', 'max:1000'],
            'ai_avatar_prompt' => ['nullable', 'string', 'max:1000'],
        ]);

        $profile = $this->gamification->getOrCreateProfile($patient);
        $profile->update([
            'ai_avatar_url' => $validated['ai_avatar_url'],
            'ai_avatar_prompt' => $validated['ai_avatar_prompt'] ?? $profile->ai_avatar_prompt,
        ]);

        return response()->json([
            'message' => 'Avatar updated successfully.',
            'gamification' => $profile->fresh(),
        ]);
    }

    public function completeTutorial(Request $request): JsonResponse
    {
        $patient = $this->resolveKidPatient($request);
        if (! $patient) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $profile = $this->gamification->getOrCreateProfile($patient);

        if ($profile->has_completed_tutorial) {
            return response()->json([
                'message' => 'Tutorial already completed.',
                'gamification' => $profile,
            ]);
        }

        $profile->update(['has_completed_tutorial' => true]);

        $xp = $this->gamification->awardImmediate(
            $patient,
            'game',
            GamificationService::XP_REWARDS['tutorial'],
            null,
            'Completed welcome tutorial'
        );

        return response()->json([
            'message' => 'Tutorial completed! Welcome bonus awarded.',
            'gamification' => $profile->fresh(),
            'reward' => $xp,
        ]);
    }

    public function unlockItem(Request $request): JsonResponse
    {
        $patient = $this->resolveKidPatient($request);
        if (! $patient) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $validated = $request->validate([
            'item_key' => ['required', 'string', 'max:100'],
            'required_level' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $profile = $this->gamification->getOrCreateProfile($patient);
        $requiredLevel = $validated['required_level'] ?? 1;

        if ($profile->current_level < $requiredLevel) {
            return response()->json([
                'message' => "Reach level {$requiredLevel} to unlock this item.",
                'current_level' => $profile->current_level,
            ], 403);
        }

        $items = is_array($profile->unlocked_items) ? $profile->unlocked_items : [];

        if (! in_array($validated['item_key'], $items, true)) {
            $items[] = $validated['item_key'];
            $profile->update(['unlocked_items' => array_values($items)]);
        }

        return response()->json([
            'message' => 'Item unlocked!',
            'unlocked_items' => $profile->fresh()->unlocked_items,
        ]);
    }

    public function exerciseReadiness(Request $request): JsonResponse
    {
        $patient = $this->resolveKidPatient($request);
        if (! $patient) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $latestToday = $patient->glucoseLogs()
            ->whereDate('logged_date', now()->toDateString())
            ->latest('logged_time')
            ->first();

        if (! $latestToday) {
            return response()->json([
                'can_exercise' => true,
                'status' => 'no_reading_today',
                'latest_reading' => null,
                'voice_key' => 'ready_check_sugar_reminder',
                'message' => 'Ready to play. Remember to log a glucose reading today.',
            ]);
        }

        $value = (float) $latestToday->reading_value;

        if ($value < 90) {
            return response()->json([
                'can_exercise' => false,
                'status' => 'low_glucose',
                'latest_reading' => $value,
                'voice_key' => 'stop_low_sugar',
                'message' => 'Blood glucose is too low for exercise. Please rest and inform your guardian.',
            ]);
        }

        if ($value > 250) {
            return response()->json([
                'can_exercise' => false,
                'status' => 'high_glucose',
                'latest_reading' => $value,
                'voice_key' => 'stop_high_sugar',
                'message' => 'Blood glucose is too high for exercise. Please hydrate, rest, and inform your guardian.',
            ]);
        }

        return response()->json([
            'can_exercise' => true,
            'status' => 'safe',
            'latest_reading' => $value,
            'voice_key' => 'ready_to_play',
            'message' => 'Blood glucose is in a safe range. Ready to start the workout.',
        ]);
    }

    public function completeCameraWorkout(Request $request): JsonResponse
    {
        $patient = $this->resolveKidPatient($request);
        if (! $patient) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $validated = $request->validate([
            'duration_seconds' => ['required', 'integer', 'min:10', 'max:1800'],
            'target_minutes' => ['nullable', 'integer', 'min:1', 'max:15'],
            'score' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'healthy_caught' => ['nullable', 'integer', 'min:0', 'max:5000'],
            'sweets_dodged' => ['nullable', 'integer', 'min:0', 'max:5000'],
        ]);

        $targetMinutes = $validated['target_minutes'] ?? 2;
        $requiredSeconds = $targetMinutes * 60;
        $completedMinutes = (int) floor($validated['duration_seconds'] / 60);

        if ($validated['duration_seconds'] < $requiredSeconds) {
            return response()->json([
                'completed_target' => false,
                'message' => "Complete at least {$targetMinutes} minute(s) to earn workout XP.",
                'duration_seconds' => $validated['duration_seconds'],
                'required_seconds' => $requiredSeconds,
                'gamification' => null,
            ]);
        }

        $profile = $this->gamification->getOrCreateProfile($patient);
        $score = (int) ($validated['score'] ?? 0);
        $isNewHighScore = $score > $profile->game_high_score;

        if ($isNewHighScore) {
            $profile->update(['game_high_score' => $score]);
        }

        $xpPoints = min(60, $completedMinutes * 15);

        $xp = $this->gamification->awardImmediate(
            $patient,
            'game',
            $xpPoints,
            null,
            "Completed {$completedMinutes} min AR camera workout (Score: {$score})"
        );

        return response()->json([
            'completed_target' => true,
            'message' => 'Workout completed and XP awarded.',
            'completed_minutes' => $completedMinutes,
            'is_new_high_score' => $isNewHighScore,
            'gamification' => $xp,
        ], 201);
    }

    private function resolveKidPatient(Request $request): ?Patient
    {
        $patient = $request->user()?->patient;

        if (! $patient || $patient->ui_mode !== 'kids') {
            return null;
        }

        return $patient;
    }
}