<?php

namespace App\Http\Controllers\Api\Admin;
use App\Http\Controllers\Controller;
use App\Models\Doctor;
use App\Models\Subscription;
use App\Models\SubscriptionDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminDoctorController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');
        $search = $request->query('search');

        $doctors = Doctor::with('user')
            ->when($status && in_array($status, ['pending', 'approved', 'rejected'], true), function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->when($search, function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('specialization', 'like', "%{$search}%")
                        ->orWhereHas('user', function ($userQuery) use ($search) {
                            $userQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        });
                });
            })
            ->latest()
            ->paginate(15);

        return response()->json($doctors, 200);
    }

    public function show(Doctor $doctor)
    {
        $doctor->load([
            'user.activeSubscription.plan',
            'schedules',
            'reviews',
        ])->loadCount([
            'patientLinks as active_patients_count' => function ($query) {
                $query->where('status', 'active');
            },
            'appointments',
        ]);

        return response()->json([
            'doctor' => $doctor,
        ], 200);
    }

    public function approve(Doctor $doctor)
    {
        $trialActivated = false;

        DB::transaction(function () use ($doctor, &$trialActivated) {
            $doctor->update(['status' => 'approved']);

            $trialPlan = SubscriptionDetail::where('slug', 'doctor_trial')->first();

            $hasPreviousTrial = Subscription::where('user_id', $doctor->user_id)
                ->where('is_trial', true)
                ->exists();

            if ($trialPlan && ! $hasPreviousTrial) {
                Subscription::create([
                    'sub_id' => $trialPlan->id,
                    'user_id' => $doctor->user_id,
                    'status' => 'active',
                    'is_trial' => true,
                    'from_date' => now()->toDateString(),
                    'to_date' => now()->addDays($trialPlan->duration)->toDateString(),
                ]);

                $trialActivated = true;
            }
        });

        return response()->json([
            'message' => $trialActivated
                ? 'Doctor approved and 1-month free AI trial activated.'
                : 'Doctor approved successfully.',
            'doctor' => $doctor->fresh('user.activeSubscription.plan'),
        ], 200);
    }

    public function reject(Doctor $doctor)
    {
        $doctor->update(['status' => 'rejected']);

        return response()->json([
            'message' => 'Doctor application rejected.',
            'doctor' => $doctor->fresh('user'),
        ], 200);
    }
}