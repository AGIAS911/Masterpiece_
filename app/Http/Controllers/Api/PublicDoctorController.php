<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Doctor;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicDoctorController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Doctor::query()
            ->where('status', 'approved')
            ->whereHas('user', fn ($q) => $q->where('is_active', true))
            ->with([
                'user:id,name,phone_number',
                'schedules' => fn ($q) => $q->where('is_active', true)->orderBy('day_of_week')->orderBy('start_time'),
            ])
            ->withAvg('reviews', 'rating')
            ->withCount('reviews');

        if ($specialization = $request->query('specialization')) {
            $query->where('specialization', 'like', "%{$specialization}%");
        }

        if ($mode = $request->query('consultation_mode')) {
            if (in_array($mode, ['online_only', 'clinic_only', 'both'], true)) {
                $query->where(function ($q) use ($mode) {
                    $q->where('consultation_mode', $mode);
                    if ($mode !== 'both') {
                        $q->orWhere('consultation_mode', 'both');
                    }
                });
            }
        }

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('specialization', 'like', "%{$search}%")
                    ->orWhere('clinic_address', 'like', "%{$search}%")
                    ->orWhere('bio', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"));
            });
        }

        $doctors = $query
            ->orderByDesc('reviews_avg_rating')
            ->orderByDesc('experience_years')
            ->paginate(12);

        return response()->json($doctors);
    }

    public function show(Doctor $doctor): JsonResponse
    {
        if ($doctor->status !== 'approved' || ! $doctor->user?->is_active) {
            return response()->json(['message' => 'Doctor not found.'], 404);
        }

        $doctor->load([
            'user:id,name,phone_number',
            'schedules' => fn ($q) => $q->where('is_active', true)->orderBy('day_of_week')->orderBy('start_time'),
            'reviews' => fn ($q) => $q->with('patient.user:id,name')->latest()->limit(10),
        ]);
        $doctor->loadAvg('reviews', 'rating')->loadCount('reviews');

        return response()->json([
            'doctor' => $doctor,
        ]);
    }

    public function availableSlots(Request $request, Doctor $doctor): JsonResponse
    {
        if ($doctor->status !== 'approved' || ! $doctor->user?->is_active) {
            return response()->json(['message' => 'Doctor not found.'], 404);
        }

        $validated = $request->validate([
            'date' => ['required', 'date', 'after_or_equal:today'],
            'type' => ['nullable', 'in:clinic,online'],
        ]);

        $date = Carbon::parse($validated['date']);
        $dateStr = $date->toDateString();
        $dayOfWeek = $date->dayOfWeek; 
        $type = $validated['type'] ?? null;

        $schedules = $doctor->schedules()
            ->where('is_active', true)
            ->where('day_of_week', $dayOfWeek)
            ->when($type, function ($q) use ($type) {
                $allowed = ['both', $type === 'online' ? 'online_only' : 'clinic_only'];
                $q->whereIn('session_type', $allowed);
            })
            ->orderBy('start_time')
            ->get();

        $bookedTimes = Appointment::where('doctor_id', $doctor->id)
            ->whereDate('appointment_date', $dateStr)
            ->where('status', '!=', 'cancelled')
            ->pluck('appointment_time')
            ->map(fn ($time) => substr((string) $time, 0, 5))
            ->toArray();

        $slots = [];

        foreach ($schedules as $schedule) {
            $cursor = Carbon::parse($dateStr . ' ' . substr((string) $schedule->start_time, 0, 5));
            $end = Carbon::parse($dateStr . ' ' . substr((string) $schedule->end_time, 0, 5));
            $duration = max(15, (int) $schedule->slot_duration_minutes);

            while ($cursor->copy()->addMinutes($duration)->lte($end)) {
                $slotTime = $cursor->format('H:i');

                $isPast = $date->isToday() && $cursor->lte(now());
                $isBooked = in_array($slotTime, $bookedTimes, true);

                if (! $isPast && ! $isBooked) {
                    $slots[] = [
                        'time' => $slotTime,
                        'duration_minutes' => $duration,
                        'session_type' => $schedule->session_type,
                    ];
                }

                $cursor->addMinutes($duration);
            }
        }

        return response()->json([
            'doctor_id' => $doctor->id,
            'date' => $dateStr,
            'day_of_week' => $dayOfWeek,
            'available_slots' => $slots,
        ]);
    }
}