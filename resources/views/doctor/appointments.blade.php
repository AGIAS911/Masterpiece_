@extends('doctor.layouts.app')

@section('title', 'Appointments — Tawazun')

@section('doctor-content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm">
        <div>
            <h1 class="text-xl font-extrabold text-slate-900">Consultation Requests &amp; Visits</h1>
            <p class="mt-0.5 text-xs text-slate-500">Confirm bookings, join online sessions, or mark visits completed.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <button data-status="all" class="appt-filter rounded-xl bg-indigo-600 px-3.5 py-1.5 text-xs font-bold text-white">All</button>
            <button data-status="pending" class="appt-filter rounded-xl border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-bold text-slate-600">Pending</button>
            <button data-status="confirmed" class="appt-filter rounded-xl border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-bold text-slate-600">Confirmed</button>
            <button data-status="completed" class="appt-filter rounded-xl border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-bold text-slate-600">Completed</button>
        </div>
    </div>

    <div id="doctorAppointmentsList" class="space-y-3">
        <div class="rounded-3xl border border-dashed border-slate-200 bg-white p-8 text-center text-sm text-slate-400">
            Loading appointments...
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/doctor/appointments.js') }}"></script>
@endpush