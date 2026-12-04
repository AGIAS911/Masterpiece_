<?php

namespace App\Http\Controllers\Api\Doctor;

use App\Http\Controllers\Controller;
use App\Models\DoctorSchedule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DoctorScheduleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $schedules = $request->user()->doctor
            ->schedules()
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get();

        return response()->json([
            'schedules' => $schedules,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $doctor = $request->user()->doctor;

        $validated = $request->validate([
            'day_of_week' => ['required', 'integer', 'between:0,6'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'slot_duration_minutes' => ['nullable', 'integer', 'in:15,20,30,45,60'],
            'session_type' => ['nullable', 'in:online_only,clinic_only,both'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if ($this->hasOverlap($doctor->id, $validated['day_of_week'], $validated['start_time'], $validated['end_time'])) {
            return response()->json([
                'message' => 'This time slot overlaps with an existing schedule on the same day.',
            ], 422);
        }

        $schedule = $doctor->schedules()->create([
            'day_of_week' => $validated['day_of_week'],
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'slot_duration_minutes' => $validated['slot_duration_minutes'] ?? 30,
            'session_type' => $validated['session_type'] ?? $doctor->consultation_mode ?? 'both',
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return response()->json([
            'message' => 'Schedule slot added successfully.',
            'schedule' => $schedule,
        ], 201);
    }

    public function update(Request $request, DoctorSchedule $schedule): JsonResponse
    {
        $doctor = $request->user()->doctor;

        if ((int) $schedule->doctor_id !== (int) $doctor->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $validated = $request->validate([
            'day_of_week' => ['sometimes', 'integer', 'between:0,6'],
            'start_time' => ['sometimes', 'date_format:H:i'],
            'end_time' => ['sometimes', 'date_format:H:i'],
            'slot_duration_minutes' => ['sometimes', 'integer', 'in:15,20,30,45,60'],
            'session_type' => ['sometimes', 'in:online_only,clinic_only,both'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $day = $validated['day_of_week'] ?? $schedule->day_of_week;
        $start = $validated['start_time'] ?? substr($schedule->start_time, 0, 5);
        $end = $validated['end_time'] ?? substr($schedule->end_time, 0, 5);

        if ($start >= $end) {
            return response()->json(['message' => 'End time must be after start time.'], 422);
        }

        if ($this->hasOverlap($doctor->id, $day, $start, $end, $schedule->id)) {
            return response()->json([
                'message' => 'This time slot overlaps with an existing schedule on the same day.',
            ], 422);
        }

        $schedule->update($validated);

        return response()->json([
            'message' => 'Schedule slot updated successfully.',
            'schedule' => $schedule->fresh(),
        ]);
    }

    public function destroy(Request $request, DoctorSchedule $schedule): JsonResponse
    {
        if ((int) $schedule->doctor_id !== (int) $request->user()->doctor->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $schedule->delete();

        return response()->json([
            'message' => 'Schedule slot deleted successfully.',
        ]);
    }

    private function hasOverlap(int $doctorId, int $dayOfWeek, string $startTime, string $endTime, ?int $ignoreId = null): bool
    {
        return DoctorSchedule::where('doctor_id', $doctorId)
            ->where('day_of_week', $dayOfWeek)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime)
            ->exists();
    }
}