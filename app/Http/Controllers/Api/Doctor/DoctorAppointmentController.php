<?php

namespace App\Http\Controllers\Api\Doctor;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DoctorAppointmentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $doctor = $request->user()->doctor;
        $status = $request->query('status');
        $date = $request->query('date');

        $appointments = $doctor->appointments()
            ->with(['patient.user', 'payment'])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($date, fn ($q) => $q->whereDate('appointment_date', $date))
            ->orderBy('appointment_date')
            ->orderBy('appointment_time')
            ->paginate(15);

        return response()->json($appointments);
    }

    public function updateStatus(Request $request, Appointment $appointment): JsonResponse
    {
        if ((int) $appointment->doctor_id !== (int) $request->user()->doctor->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $validated = $request->validate([
            'status' => ['required', 'in:confirmed,completed,cancelled'],
            'payment_status' => ['nullable', 'in:pending,paid,failed,refunded'],
            'meeting_url' => ['nullable', 'url', 'max:500'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($appointment, $validated) {
            $appointment->update([
                'status' => $validated['status'],
                'meeting_url' => array_key_exists('meeting_url', $validated)
                    ? $validated['meeting_url']
                    : $appointment->meeting_url,
                'notes' => array_key_exists('notes', $validated)
                    ? $validated['notes']
                    : $appointment->notes,
            ]);

            if (! empty($validated['payment_status'])) {
                $payment = Payment::where('appointment_id', $appointment->id)->first();

                if ($payment) {
                    $payment->update([
                        'status' => $validated['payment_status'],
                        'paid_at' => $validated['payment_status'] === 'paid'
                            ? ($payment->paid_at ?? now())
                            : null,
                    ]);
                }
            }
        });

        return response()->json([
            'message' => 'Appointment updated successfully.',
            'appointment' => $appointment->fresh(['patient.user', 'payment']),
        ]);
    }
}