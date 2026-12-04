<?php

namespace App\Services;

use App\Models\User;

class SubscriptionGateService
{
    private const FREE_DEFAULTS = [
        'guardian' => [
            'max_children' => 1,
            'max_daily_ai_meals' => 2,
            'history_days' => 14,
            'critical_alerts' => false,
            'weekly_ai_summary' => false,
            'pdf_export' => false,
        ],
        'doctor' => [
            'max_patients' => 5,
            'ai_brief' => false,
            'critical_radar' => false,
            'priority_listing' => false,
        ],
        'patient' => [
            'max_daily_ai_meals' => 2,
            'history_days' => 14,
            'pdf_export' => false,
            'ai_pattern_insights' => false,
            'smart_meal_suggestions' => false,
        ],
    ];

    public function getFeatures(User $user): array
    {
        $role = $user->primary_role;
        $defaults = self::FREE_DEFAULTS[$role] ?? [];

        $subscription = $user->relationLoaded('activeSubscription')
            ? $user->activeSubscription
            : $user->activeSubscription()->with('plan')->first();

        $planFeatures = $subscription?->plan?->features;

        if (! is_array($planFeatures)) {
            return $defaults;
        }

        return array_merge($defaults, $planFeatures);
    }

    public function hasFeature(User $user, string $feature): bool
    {
        $features = $this->getFeatures($user);

        return (bool) ($features[$feature] ?? false);
    }

    public function getLimit(User $user, string $key, ?int $fallback = null): ?int
    {
        $features = $this->getFeatures($user);

        if (! array_key_exists($key, $features)) {
            return $fallback;
        }

        $value = $features[$key];

        if ($value === null || (int) $value < 0) {
            return null;  
        }

        return (int) $value;
    }

    public function canAddChild(User $guardian): bool
    {
        $limit = $this->getChildrenLimit($guardian);

        if ($limit === null) {
            return true;
        }

        return $guardian->dependents()->count() < $limit;
    }

    public function getChildrenLimit(User $guardian): ?int
    {
        $features = $this->getFeatures($guardian);
        $raw = $features['max_children'] ?? $features['max_dependents'] ?? 1;

        if ($raw === null || (int) $raw < 0) {
            return null;
        }

        return (int) $raw;
    }

    public function canAcceptPatient(User $doctorUser): bool
    {
        $limit = $this->getLimit($doctorUser, 'max_patients', 5);

        if ($limit === null) {
            return true;
        }

        $activePatientsCount = $doctorUser->doctor?->patientLinks()
            ->where('status', 'active')
            ->count() ?? 0;

        return $activePatientsCount < $limit;
    }

    public function guardianQuota(User $guardian): array
    {
        $subscription = $guardian->activeSubscription()->with('plan')->first();
        $used = $guardian->dependents()->count();
        $limit = $this->getChildrenLimit($guardian);

        return [
            'plan_name' => $subscription?->plan?->name ?? 'Free Tier',
            'plan_slug' => $subscription?->plan?->slug ?? 'free',
            'children_used' => $used,
            'children_limit' => $limit,
            'can_add_more' => $limit === null || $used < $limit,
            'features' => $this->getFeatures($guardian),
        ];
    }


    public function doctorQuota(User $doctorUser): array
    {
        $subscription = $doctorUser->activeSubscription()->with('plan')->first();
        $used = $doctorUser->doctor?->patientLinks()
            ->where('status', 'active')
            ->count() ?? 0;
        $limit = $this->getLimit($doctorUser, 'max_patients', 5);

        return [
            'plan_name' => $subscription?->plan?->name ?? 'Free Tier',
            'plan_slug' => $subscription?->plan?->slug ?? 'free',
            'patients_used' => $used,
            'patients_limit' => $limit,
            'can_accept_more' => $limit === null || $used < $limit,
            'features' => $this->getFeatures($doctorUser),
        ];
    }
}