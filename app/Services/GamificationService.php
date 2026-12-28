<?php

namespace App\Services;

use App\Models\KidsGamification;
use App\Models\Patient;
use App\Models\XpTransaction;
use Illuminate\Support\Facades\DB;

class GamificationService
{
    public const XP_REWARDS = [
        'glucose_log' => 15,
        'meal_log' => 10,
        'insulin_log' => 15,
        'weight_log' => 20,
        'tutorial' => 30,
    ];

    public const XP_PER_LEVEL = 100;

    public function getOrCreateProfile(Patient $patient): KidsGamification
    {
        return KidsGamification::firstOrCreate(
            ['patient_id' => $patient->id],
            [
                'total_xp' => 0,
                'current_level' => 1,
                'unlocked_items' => [],
                'has_completed_tutorial' => false,
                'game_high_score' => 0,
            ]
        );
    }

    public function calculateLevel(int $totalXp): int
    {
        return max(1, (int) floor(max(0, $totalXp) / self::XP_PER_LEVEL) + 1);
    }

    public function awardImmediate(
        Patient $patient,
        string $sourceType,
        int $points,
        ?int $sourceId = null,
        ?string $message = null,
        ?int $awardedByUserId = null
    ): ?array {
        if ($patient->ui_mode !== 'kids' || $points <= 0) {
            return null;
        }

        return DB::transaction(function () use ($patient, $sourceType, $points, $sourceId, $message, $awardedByUserId) {
            $profile = $this->getOrCreateProfile($patient);
            $oldLevel = $profile->current_level;

            $tx = XpTransaction::create([
                'patient_id' => $patient->id,
                'awarded_by_user_id' => $awardedByUserId ?? $patient->user_id,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'points' => $points,
                'message' => $message,
                'is_claimed' => true,
            ]);

            $newTotal = $profile->total_xp + $points;
            $newLevel = $this->calculateLevel($newTotal);

            $profile->update([
                'total_xp' => $newTotal,
                'current_level' => $newLevel,
            ]);

            return [
                'points_earned' => $points,
                'total_xp' => $newTotal,
                'current_level' => $newLevel,
                'leveled_up' => $newLevel > $oldLevel,
                'xp_to_next_level' => ($newLevel * self::XP_PER_LEVEL) - $newTotal,
                'transaction' => $tx,
            ];
        });
    }

    public function claimGift(Patient $patient, XpTransaction $transaction): array
    {
        return DB::transaction(function () use ($patient, $transaction) {
            $profile = $this->getOrCreateProfile($patient);
            $oldLevel = $profile->current_level;

            $transaction->update(['is_claimed' => true]);

            $newTotal = max(0, $profile->total_xp + (int) $transaction->points);
            $newLevel = $this->calculateLevel($newTotal);

            $profile->update([
                'total_xp' => $newTotal,
                'current_level' => $newLevel,
            ]);

            return [
                'points_claimed' => (int) $transaction->points,
                'total_xp' => $newTotal,
                'current_level' => $newLevel,
                'leveled_up' => $newLevel > $oldLevel,
                'xp_to_next_level' => ($newLevel * self::XP_PER_LEVEL) - $newTotal,
                'transaction' => $transaction->fresh(),
            ];
        });
    }

    public function deductXp(
        Patient $patient,
        int $points,
        string $message,
        int $guardianUserId
    ): array {
        $deduction = abs($points);

        return DB::transaction(function () use ($patient, $deduction, $message, $guardianUserId) {
            $profile = $this->getOrCreateProfile($patient);

            $tx = XpTransaction::create([
                'patient_id' => $patient->id,
                'awarded_by_user_id' => $guardianUserId,
                'source_type' => 'guardian_deduction',
                'source_id' => $guardianUserId,
                'points' => -$deduction,
                'message' => $message,
                'is_claimed' => true,
            ]);

            $newTotal = max(0, $profile->total_xp - $deduction);
            $newLevel = $this->calculateLevel($newTotal);

            $profile->update([
                'total_xp' => $newTotal,
                'current_level' => $newLevel,
            ]);

            return [
                'points_deducted' => $deduction,
                'total_xp' => $newTotal,
                'current_level' => $newLevel,
                'xp_to_next_level' => ($newLevel * self::XP_PER_LEVEL) - $newTotal,
                'transaction' => $tx,
            ];
        });
    }


    public function deductSilently(
        \App\Models\Patient $patient,
        int $guardianUserId,
        int $points,
        ?int $sourceId = null
    ): array {
        $deduct = abs($points);

        return \Illuminate\Support\Facades\DB::transaction(function () use ($patient, $guardianUserId, $deduct, $sourceId) {
            $profile = \App\Models\KidsGamification::firstOrCreate(
                ['patient_id' => $patient->id],
                ['total_xp' => 0, 'current_level' => 1, 'unlocked_items' => []]
            );

            $newXp = max(0, (int) $profile->total_xp - $deduct);
            $newLevel = max(1, (int) floor($newXp / 100) + 1);

            $profile->update([
                'total_xp' => $newXp,
                'current_level' => $newLevel,
            ]);

            \App\Models\XpTransaction::create([
                'patient_id' => $patient->id,
                'awarded_by_user_id' => $guardianUserId,
                'source_type' => 'guardian_deduction',
                'source_id' => $sourceId,
                'points' => -$deduct,
                'message' => null,
                'is_claimed' => true,
            ]);

            return [
                'points_deducted' => $deduct,
                'total_xp' => $newXp,
                'current_level' => $newLevel,
            ];
        });
    }
}
