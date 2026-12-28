<?php

namespace App\Http\Controllers\Api\Doctor;

use App\Http\Controllers\Controller;
use App\Models\DoctorCareSubscription;
use App\Models\DoctorPatient;
use App\Services\SubscriptionGateService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DoctorCareSubscriptionController extends Controller
{
    public function __construct(
        private SubscriptionGateService $gate
    ) {}

    public function index(Request $request): JsonResponse
    {
        $doctor = $request->user()->doctor;
        $status = $request->query('status');

        $requests = DoctorCareSubscription::with([
            'guardian:id,name,email,phone_number',
            'patients.user:id,name',
        ])
            ->where('doctor_id', $doctor->id)
            ->when($status && $status !== 'all', fn ($q) => $q->where('status', $status))
            ->orderByRaw("FIELD(status, 'pending_review', 'approved_unpaid', 'active', 'rejected', 'cancelled', 'expired')")
            ->latest('id')
            ->get();

        return response()->json([
            'care_requests' => $requests,
            'pending_count' => DoctorCareSubscription::where('doctor_id', $doctor->id)
                ->where('status', 'pending_review')
                ->count(),
        ]);
    }

    public function preview(Request $request, DoctorCareSubscription $careSubscription): JsonResponse
    {
        $doctor = $request->user()->doctor;

        if ((int) $careSubscription->doctor_id !== (int) $doctor->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $careSubscription->load([
            'guardian:id,name,email,phone_number',
            'patients.user:id,name',
        ]);

        $since = now()->subDays(14)->toDateString();

        $childrenPreview = $careSubscription->patients->map(function ($patient) use ($since) {
            $recentGlucose = $patient->glucoseLogs()
                ->where('verification_status', '!=', 'rejected')
                ->latest('logged_date')
                ->latest('logged_time')
                ->limit(6)
                ->get(['id', 'reading_value', 'measurement_time', 'verification_status', 'logged_date', 'logged_time']);

            $recentMeals = $patient->mealLogs()
                ->where('verification_status', '!=', 'rejected')
                ->latest('logged_date')
                ->latest('logged_time')
                ->limit(5)
                ->get(['id', 'meal_type', 'food_name', 'calories', 'carbs_grams', 'sugar_grams', 'logged_date', 'logged_time']);

            $recentInsulin = $patient->insulinLogs()
                ->where('verification_status', '!=', 'rejected')
                ->latest('logged_date')
                ->latest('logged_time')
                ->limit(5)
                ->get(['id', 'insulin_type', 'units', 'notes', 'logged_date', 'logged_time']);

            $periodGlucose = $patient->glucoseLogs()
                ->where('verification_status', '!=', 'rejected')
                ->where('logged_date', '>=', $since)
                ->pluck('reading_value');

            $avgGlucose = $periodGlucose->count() > 0 ? round($periodGlucose->avg(), 1) : null;
            $criticalCount = $periodGlucose->filter(fn ($v) => $v < 70 || $v > 250)->count();

            return [
                'id' => $patient->id,
                'name' => $patient->user?->name ?? 'Child',
                'age' => $patient->date_of_birth ? Carbon::parse($patient->date_of_birth)->age : null,
                'date_of_birth' => $patient->date_of_birth,
                'gender' => $patient->gender,
                'diabetes_type' => $patient->diabetes_type,
                'hba1c_latest' => $patient->hba1c_latest,
                'target_glucose' => $patient->target_glucose,
                'daily_carb_goal' => $patient->daily_carb_goal,
                'height_cm' => $patient->height_cm,
                'current_weight' => $patient->current_weight,
                'insulin_regimen' => $patient->insulin_regimen,
                'emergency_contact' => $patient->emergency_contact,
                'stats_14d' => [
                    'avg_glucose' => $avgGlucose,
                    'readings_count' => $periodGlucose->count(),
                    'critical_count' => $criticalCount,
                ],
                'recent_glucose' => $recentGlucose,
                'recent_meals' => $recentMeals,
                'recent_insulin' => $recentInsulin,
            ];
        })->values();

        return response()->json([
            'care_request' => $careSubscription,
            'children_preview' => $childrenPreview,
        ]);
    }

    public function review(Request $request, DoctorCareSubscription $careSubscription): JsonResponse
    {
        $user = $request->user();
        $doctor = $user->doctor;

        if ((int) $careSubscription->doctor_id !== (int) $doctor->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        if ($careSubscription->status !== 'pending_review') {
            return response()->json(['message' => 'This care request has already been reviewed.'], 422);
        }

        $validated = $request->validate([
            'action' => ['required', 'in:approve,reject'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'doctor_note' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($validated['action'] === 'reject') {
            $careSubscription->update([
                'status' => 'rejected',
                'doctor_note' => $validated['doctor_note'] ?? null,
                'reviewed_at' => now(),
            ]);

            return response()->json([
                'message' => 'Care request declined.',
                'care_request' => $careSubscription->fresh(['guardian:id,name,email,phone_number', 'patients.user:id,name']),
            ]);
        }

        if (! $this->gate->canAcceptPatient($user)) {
            return response()->json([
                'message' => 'You have reached the maximum number of active patients allowed on your current plan.',
                'upgrade_required' => true,
            ], 403);
        }

        $subtotal = (float) $careSubscription->subtotal_amount;
        $discount = round((float) ($validated['discount_amount'] ?? 0), 2);

        if ($discount > $subtotal) {
            return response()->json([
                'message' => "Discount cannot exceed the subtotal ({$subtotal} JOD).",
            ], 422);
        }

        $finalAmount = max(0, round($subtotal - $discount, 2));

        DB::transaction(function () use ($careSubscription, $doctor, $discount, $finalAmount, $validated) {
            if ($finalAmount <= 0) {
                $careSubscription->update([
                    'status' => 'active',
                    'discount_amount' => $discount,
                    'final_amount' => 0,
                    'doctor_note' => $validated['doctor_note'] ?? null,
                    'reviewed_at' => now(),
                    'starts_at' => now(),
                    'ends_at' => now()->addDays(30),
                ]);

                $patientIds = $careSubscription->patients()->pluck('patients.id')->all();
                foreach ($patientIds as $patientId) {
                    DoctorPatient::updateOrCreate(
                        ['doctor_id' => $doctor->id, 'patient_id' => $patientId],
                        ['status' => 'active', 'started_at' => now()]
                    );
                }
            } else {
                $careSubscription->update([
                    'status' => 'approved_unpaid',
                    'discount_amount' => $discount,
                    'final_amount' => $finalAmount,
                    'doctor_note' => $validated['doctor_note'] ?? null,
                    'reviewed_at' => now(),
                ]);
            }
        });

        $careSubscription->refresh()->load(['guardian:id,name,email,phone_number', 'patients.user:id,name']);

        return response()->json([
            'message' => $finalAmount <= 0
                ? 'Request approved with full discount and care activated immediately.'
                : "Request approved! Final fee is {$finalAmount} JOD — awaiting parent Stripe payment.",
            'care_request' => $careSubscription,
        ]);
    }
}