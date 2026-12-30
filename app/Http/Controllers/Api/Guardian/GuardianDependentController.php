<?php

namespace App\Http\Controllers\Api\Guardian;

use App\Http\Controllers\Controller;
use App\Models\KidsGamification;
use App\Models\Patient;
use App\Models\User;
use App\Services\SubscriptionGateService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GuardianDependentController extends Controller
{
    public function __construct(
        private SubscriptionGateService $gate
    ) {}

    public function index(Request $request): JsonResponse
    {
        $guardian = $request->user();
        $alertsEnabled = $this->hasAlertsAccess($guardian);

        $dependents = $guardian->dependents()
            ->with([
                'user',
                'gamification',
                'activeTreatmentPlan',
                'glucoseLogs' => fn ($q) => $q
                    ->where('verification_status', '!=', 'rejected')
                    ->latest('logged_date')
                    ->latest('logged_time')
                    ->limit(1),
                'doctorLinks' => fn ($q) => $q
                    ->where('status', 'active')
                    ->with('doctor.user:id,name,phone_number,email')
                    ->latest('started_at')
                    ->limit(1),
            ])
            ->latest()
            ->get();

        $dependents->each(function ($patient) {
            $patient->setAttribute('latest_glucose', $patient->glucoseLogs->first());
            $patient->setAttribute('age', $patient->date_of_birth ? Carbon::parse($patient->date_of_birth)->age : null);
            $patient->setAttribute('active_doctor', $patient->doctorLinks->first()?->doctor);
        });

        $familyAlerts = $alertsEnabled
            ? $this->collectFamilyAlerts($dependents)
            : [];

        return response()->json([
            'dependents' => $dependents,
            'quota' => $this->gate->guardianQuota($guardian),
            'alerts_enabled' => $alertsEnabled,
            'family_alerts' => $familyAlerts,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $guardian = $request->user();

        if (! $this->gate->canAddChild($guardian)) {
            return response()->json([
                'message' => 'You have reached the maximum number of children allowed on your current plan. Upgrade to Family Care to add more.',
                'upgrade_required' => true,
                'quota' => $this->gate->guardianQuota($guardian),
            ], 403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'gender' => ['required', 'in:male,female'],
            'guardian_relationship' => ['nullable', 'string', 'max:50'],
            'emergency_contact' => ['nullable', 'string', 'max:30'],
            'diabetes_type' => ['required', 'in:type1,type2'],
        ]);

        $age = Carbon::parse($validated['date_of_birth'])->age;

        if ($age >= 18) {
            return response()->json([
                'message' => 'Tawazun is exclusively for diabetic children under 18 years old.',
            ], 422);
        }

        $dependent = DB::transaction(function () use ($guardian, $validated) {
            $childUser = User::create([
                'name' => $validated['name'],
                'email' => 'kid.' . Str::lower(Str::random(10)) . '@kids.tawazun.local',
                'phone_number' => null,
                'password' => Str::random(32),
                'primary_role' => 'patient',
                'is_active' => true,
                'register_date' => now()->toDateString(),
            ]);

            $patient = Patient::create([
                'user_id' => $childUser->id,
                'guardian_id' => $guardian->id,
                'guardian_relationship' => $validated['guardian_relationship'] ?? 'Parent',
                'emergency_contact' => $validated['emergency_contact'] ?? $guardian->phone_number,
                'ui_mode' => 'kids',
                'login_code' => $this->generateUniqueLoginCode(),
                'date_of_birth' => $validated['date_of_birth'],
                'gender' => $validated['gender'],
                'health_condition' => 'diabetes',
                'diabetes_type' => $validated['diabetes_type'],
                'insulin_regimen' => 'none',
            ]);

            KidsGamification::create([
                'patient_id' => $patient->id,
                'total_xp' => 0,
                'current_level' => 1,
                'unlocked_items' => [],
                'has_completed_tutorial' => false,
                'game_high_score' => 0,
            ]);

            return $patient;
        });

        $dependent->load(['user', 'gamification']);

        return response()->json([
            'message' => 'Child profile created successfully.',
            'dependent' => $dependent,
            'quota' => $this->gate->guardianQuota($guardian),
        ], 201);
    }

    public function show(Request $request, Patient $patient): JsonResponse
    {
        if ($error = $this->ensureOwnership($request, $patient)) {
            return $error;
        }

        $patient->load(['user', 'gamification', 'activeTreatmentPlan']);

        return response()->json([
            'dependent' => $patient,
        ]);
    }

    public function update(Request $request, Patient $patient): JsonResponse
    {
        if ($error = $this->ensureOwnership($request, $patient)) {
            return $error;
        }

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'guardian_relationship' => ['nullable', 'string', 'max:50'],
            'emergency_contact' => ['nullable', 'string', 'max:30'],
        ]);

        DB::transaction(function () use ($patient, $validated) {
            if (isset($validated['name']) && $patient->user) {
                $patient->user->update(['name' => $validated['name']]);
            }

            $patientFields = collect($validated)->except('name')->toArray();

            if (! empty($patientFields)) {
                $patient->update($patientFields);
            }
        });

        return response()->json([
            'message' => 'Child profile updated successfully.',
            'dependent' => $patient->fresh(['user', 'gamification', 'activeTreatmentPlan']),
        ]);
    }

    public function regenerateCode(Request $request, Patient $patient): JsonResponse
    {
        if ($error = $this->ensureOwnership($request, $patient)) {
            return $error;
        }

        $newCode = DB::transaction(function () use ($patient) {
            $code = $this->generateUniqueLoginCode();

            $patient->update(['login_code' => $code]);
            $patient->user?->tokens()->delete();

            return $code;
        });

        return response()->json([
            'message' => 'Login code regenerated and previous child sessions revoked.',
            'login_code' => $newCode,
            'dependent_id' => $patient->id,
        ]);
    }

    private function hasAlertsAccess(User $guardian): bool
    {
        if ($this->gate->hasFeature($guardian, 'critical_alerts')) {
            return true;
        }

        $active = $guardian->activeSubscription()->with('plan')->first();

        return $active !== null && (float) ($active->plan?->price ?? 0) > 0;
    }

    private function collectFamilyAlerts(Collection $dependents): array
    {
        $since48h = now()->subDays(2)->toDateString();
        $since24h = now()->subDay()->toDateString();
        $alerts = [];

        foreach ($dependents as $patient) {
            $childName = $patient->user?->name ?? 'Child';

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
                    'child_name' => $childName,
                    'severity' => 'critical',
                    'title' => 'Low Blood Sugar (< 70 mg/dL)',
                    'detail' => "{$hypo->reading_value} mg/dL ({$hypo->measurement_time})",
                    'logged_date' => Carbon::parse($hypo->logged_date)->toDateString(),
                    'logged_time' => substr((string) $hypo->logged_time, 0, 5),
                ];
            }

            $hyper = $recentGlucose->first(fn ($g) => (float) $g->reading_value > 250);
            if ($hyper) {
                $alerts[] = [
                    'patient_id' => $patient->id,
                    'child_name' => $childName,
                    'severity' => 'critical',
                    'title' => 'High Blood Sugar (> 250 mg/dL)',
                    'detail' => "{$hyper->reading_value} mg/dL ({$hyper->measurement_time})",
                    'logged_date' => Carbon::parse($hyper->logged_date)->toDateString(),
                    'logged_time' => substr((string) $hyper->logged_time, 0, 5),
                ];
            }

            if ($recentGlucose->isEmpty()) {
                $alerts[] = [
                    'patient_id' => $patient->id,
                    'child_name' => $childName,
                    'severity' => 'warning',
                    'title' => 'No Glucose Logs (48h)',
                    'detail' => 'No blood glucose readings logged in the last 48 hours',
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
                        'child_name' => $childName,
                        'severity' => 'warning',
                        'title' => 'Basal Insulin Not Logged',
                        'detail' => 'Daily basal insulin has not been logged in the past 24 hours',
                        'logged_date' => '',
                        'logged_time' => '',
                    ];
                }
            }
        }

        usort($alerts, function (array $a, array $b) {
            $rank = ['critical' => 0, 'warning' => 1];
            return ($rank[$a['severity']] ?? 2) <=> ($rank[$b['severity']] ?? 2);
        });

        return $alerts;
    }

    private function ensureOwnership(Request $request, Patient $patient): ?JsonResponse
    {
        if ((int) $patient->guardian_id !== (int) $request->user()->id) {
            return response()->json([
                'message' => 'Forbidden. You do not have access to this dependent profile.',
            ], 403);
        }

        return null;
    }

    private function generateUniqueLoginCode(): string
    {
        $chars = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

        do {
            $part = '';
            for ($i = 0; $i < 6; $i++) {
                $part .= $chars[random_int(0, strlen($chars) - 1)];
            }
            $code = 'TWZ-' . $part;
        } while (Patient::where('login_code', $code)->exists());

        return $code;
    }
}