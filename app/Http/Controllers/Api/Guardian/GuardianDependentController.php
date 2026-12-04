<?php

namespace App\Http\Controllers\Api\Guardian;

use App\Http\Controllers\Controller;
use App\Models\KidsGamification;
use App\Models\Patient;
use App\Models\User;
use App\Models\WeightLog;
use App\Services\SubscriptionGateService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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

        $dependents = $guardian->dependents()
            ->with(['user', 'gamification', 'activeTreatmentPlan'])
            ->latest()
            ->get();

        return response()->json([
            'dependents' => $dependents,
            'quota' => $this->gate->guardianQuota($guardian),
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
            'health_condition' => ['required', 'in:diabetes,obesity,both'],
            'diabetes_type' => ['required_if:health_condition,diabetes,both', 'nullable', 'in:type1,type2'],
            'height_cm' => ['nullable', 'numeric', 'min:40', 'max:230'],
            'current_weight' => ['nullable', 'numeric', 'min:5', 'max:250'],
            'target_weight' => ['nullable', 'numeric', 'min:5', 'max:250'],
            'hba1c_latest' => ['nullable', 'numeric', 'min:3', 'max:20'],
            'ui_mode' => ['nullable', 'in:kids,adult'],
        ]);

        $age = Carbon::parse($validated['date_of_birth'])->age;

        if ($age >= 18) {
            return response()->json([
                'message' => 'Dependents must be under 18 years old. Adults should register independently.',
            ], 422);
        }

        $uiMode = $age <= 12 ? 'kids' : ($validated['ui_mode'] ?? 'kids');
        $diabetesType = $validated['health_condition'] === 'obesity'
            ? null
            : ($validated['diabetes_type'] ?? null);

        $dependent = DB::transaction(function () use ($guardian, $validated, $uiMode, $diabetesType) {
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
                'guardian_relationship' => $validated['guardian_relationship'] ?? 'parent',
                'emergency_contact' => $validated['emergency_contact'] ?? $guardian->phone_number,
                'ui_mode' => $uiMode,
                'login_code' => $this->generateUniqueLoginCode(),
                'date_of_birth' => $validated['date_of_birth'],
                'gender' => $validated['gender'],
                'health_condition' => $validated['health_condition'],
                'diabetes_type' => $diabetesType,
                'height_cm' => $validated['height_cm'] ?? null,
                'current_weight' => $validated['current_weight'] ?? null,
                'target_weight' => $validated['target_weight'] ?? null,
                'hba1c_latest' => $validated['hba1c_latest'] ?? null,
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

            if (! empty($validated['current_weight'])) {
                WeightLog::create([
                    'patient_id' => $patient->id,
                    'weight' => $validated['current_weight'],
                    'logged_date' => now()->toDateString(),
                ]);
            }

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
            'health_condition' => ['sometimes', 'in:diabetes,obesity,both'],
            'diabetes_type' => ['nullable', 'in:type1,type2'],
            'height_cm' => ['nullable', 'numeric', 'min:40', 'max:230'],
            'current_weight' => ['nullable', 'numeric', 'min:5', 'max:250'],
            'target_weight' => ['nullable', 'numeric', 'min:5', 'max:250'],
            'hba1c_latest' => ['nullable', 'numeric', 'min:3', 'max:20'],
        ]);

        $newCondition = $validated['health_condition'] ?? $patient->health_condition;
        if ($newCondition === 'obesity') {
            $validated['diabetes_type'] = null;
        }

        DB::transaction(function () use ($patient, $validated) {
            if (isset($validated['name']) && $patient->user) {
                $patient->user->update(['name' => $validated['name']]);
            }

            $oldWeight = $patient->current_weight;
            $patientFields = collect($validated)->except('name')->toArray();

            if (! empty($patientFields)) {
                $patient->update($patientFields);
            }

            if (
                array_key_exists('current_weight', $validated)
                && $validated['current_weight'] !== null
                && (float) $validated['current_weight'] !== (float) $oldWeight
            ) {
                WeightLog::create([
                    'patient_id' => $patient->id,
                    'weight' => $validated['current_weight'],
                    'logged_date' => now()->toDateString(),
                ]);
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