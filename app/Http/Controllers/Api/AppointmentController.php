<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\DoctorReview;
use App\Models\Patient;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AppointmentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $patientIds = $this->accessiblePatientIds($user);

        if (empty($patientIds)) {
            return response()->json(['data' => []]);
        }

        $appointments = Appointment::whereIn('patient_id', $patientIds)
            ->when($request->query('patient_id'), function ($q, $patientId) use ($patientIds) {
                if (in_array((int) $patientId, $patientIds, true)) {
                    $q->where('patient_id', (int) $patientId);
                }
            })
            ->when($request->query('status'), fn ($q, $status) => $q->where('status', $status))
            ->with(['doctor.user:id,name', 'patient.user:id,name', 'payment'])
            ->orderByDesc('appointment_date')
            ->orderByDesc('appointment_time')
            ->paginate(15);

        return response()->json($appointments);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'doctor_id' => ['required', 'integer', 'exists:doctors,id'],
            'patient_id' => [$user->primary_role === 'guardian' ? 'required' : 'nullable', 'integer', 'exists:patients,id'],
            'appointment_date' => ['required', 'date', 'after_or_equal:today'],
            'appointment_time' => ['required', 'date_format:H:i'],
            'type' => ['required', 'in:clinic,online'],
            'payment_method' => ['required', 'in:cliq,cash'],
            'receipt_image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($user->primary_role === 'guardian') {
            $patient = Patient::where('id', $validated['patient_id'])
                ->where('guardian_id', $user->id)
                ->first();

            if (! $patient) {
                return response()->json(['message' => 'Forbidden. You can only book for your own dependents.'], 403);
            }
        } else {
            $patient = $user->patient;

            if (! $patient) {
                return response()->json(['message' => 'Patient profile not found.'], 404);
            }

            if ($patient->ui_mode === 'kids') {
                return response()->json(['message' => 'Appointments for children must be booked by their guardian.'], 403);
            }
        }

        $doctor = Doctor::with('user')->find($validated['doctor_id']);

        if (! $doctor || $doctor->status !== 'approved' || ! $doctor->user?->is_active) {
            return response()->json(['message' => 'This doctor is not available for booking.'], 422);
        }

        $type = $validated['type'];
        if (
            ($type === 'online' && $doctor->consultation_mode === 'clinic_only')
            || ($type === 'clinic' && $doctor->consultation_mode === 'online_only')
        ) {
            return response()->json([
                'message' => "This doctor does not offer {$type} consultations.",
            ], 422);
        }

        if ($type === 'online' && $validated['payment_method'] === 'cash') {
            return response()->json([
                'message' => 'Online consultations must be paid via CliQ.',
            ], 422);
        }

        $date = Carbon::parse($validated['appointment_date']);
        $time = $validated['appointment_time'];
        $allowedSessionTypes = ['both', $type === 'online' ? 'online_only' : 'clinic_only'];

        $matchingSchedule = $doctor->schedules()
            ->where('is_active', true)
            ->where('day_of_week', $date->dayOfWeek)
            ->whereIn('session_type', $allowedSessionTypes)
            ->where('start_time', '<=', $time . ':00')
            ->where('end_time', '>', $time . ':00')
            ->first();

        if (! $matchingSchedule) {
            return response()->json([
                'message' => 'The selected time does not match the doctor schedule for this day.',
            ], 422);
        }

        $alreadyBooked = Appointment::where('doctor_id', $doctor->id)
            ->whereDate('appointment_date', $date->toDateString())
            ->where('appointment_time', 'like', $time . '%')
            ->where('status', '!=', 'cancelled')
            ->exists();

        if ($alreadyBooked) {
            return response()->json([
                'message' => 'This time slot has already been booked. Please choose another slot.',
            ], 422);
        }

        $receiptPath = ($validated['payment_method'] === 'cliq' && $request->hasFile('receipt_image'))
            ? $request->file('receipt_image')->store('receipts', 'public')
            : null;

        $fee = $type === 'online' ? (float) $doctor->online_fee : (float) $doctor->clinic_fee;

        [$appointment, $payment] = DB::transaction(function () use ($patient, $doctor, $user, $date, $time, $type, $validated, $fee, $receiptPath) {
            $appointment = Appointment::create([
                'patient_id' => $patient->id,
                'doctor_id' => $doctor->id,
                'initiated_by' => 'patient',
                'appointment_date' => $date->toDateString(),
                'appointment_time' => $time,
                'type' => $type,
                'status' => 'pending',
                'notes' => $validated['notes'] ?? null,
            ]);

            $payment = Payment::create([
                'user_id' => $user->id,
                'appointment_id' => $appointment->id,
                'doctor_id' => $doctor->id,
                'amount' => $fee,
                'method' => $validated['payment_method'],
                'status' => 'pending',
                'receipt_image' => $receiptPath,
            ]);

            return [$appointment, $payment];
        });

        $appointment->load(['doctor.user:id,name', 'patient.user:id,name']);

        return response()->json([
            'message' => 'Appointment booked successfully.',
            'appointment' => $appointment,
            'payment' => $payment,
            'cliq_alias' => $validated['payment_method'] === 'cliq' ? $doctor->cliq_alias : null,
        ], 201);
    }

    public function cancel(Request $request, Appointment $appointment): JsonResponse
    {
        if (! $this->canAccessAppointment($request->user(), $appointment)) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        if (in_array($appointment->status, ['completed', 'cancelled'], true)) {
            return response()->json([
                'message' => "Cannot cancel an appointment that is already {$appointment->status}.",
            ], 422);
        }

        $appointment->update(['status' => 'cancelled']);

        return response()->json([
            'message' => 'Appointment cancelled successfully.',
            'appointment' => $appointment->fresh(),
        ]);
    }

    public function storeReview(Request $request, Appointment $appointment): JsonResponse
    {
        if (! $this->canAccessAppointment($request->user(), $appointment)) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        if ($appointment->status !== 'completed') {
            return response()->json([
                'message' => 'You can only review a completed appointment.',
            ], 422);
        }

        if (DoctorReview::where('appointment_id', $appointment->id)->exists()) {
            return response()->json([
                'message' => 'You have already submitted a review for this appointment.',
            ], 422);
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $review = DoctorReview::create([
            'appointment_id' => $appointment->id,
            'doctor_id' => $appointment->doctor_id,
            'patient_id' => $appointment->patient_id,
            'rating' => $validated['rating'],
            'comment' => $validated['comment'] ?? null,
        ]);

        return response()->json([
            'message' => 'Thank you for your review!',
            'review' => $review,
        ], 201);
    }

    private function accessiblePatientIds($user): array
    {
        if ($user->primary_role === 'guardian') {
            return $user->dependents()->pluck('id')->map(fn ($id) => (int) $id)->toArray();
        }

        return $user->patient ? [(int) $user->patient->id] : [];
    }

    private function canAccessAppointment($user, Appointment $appointment): bool
    {
        return in_array((int) $appointment->patient_id, $this->accessiblePatientIds($user), true);
    }
}