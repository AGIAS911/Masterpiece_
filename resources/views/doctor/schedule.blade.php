@extends('doctor.layouts.app')

@section('title', 'Weekly Schedule — Tawazun')

@section('doctor-content')
<div class="grid gap-6 lg:grid-cols-5">
    <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm lg:col-span-2">
        <h2 class="text-lg font-extrabold text-slate-900">Add Availability Slot</h2>
        <p class="mt-0.5 text-xs text-slate-500">Define your weekly hours for follow-up sessions.</p>

        <form id="scheduleForm" class="mt-4 space-y-3.5">
            <div>
                <label class="mb-1 block text-xs font-bold text-slate-600">Day of Week</label>
                <select name="day_of_week" required class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500">
                    <option value="0">Sunday</option>
                    <option value="1">Monday</option>
                    <option value="2">Tuesday</option>
                    <option value="3">Wednesday</option>
                    <option value="4">Thursday</option>
                    <option value="5">Friday</option>
                    <option value="6">Saturday</option>
                </select>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="mb-1 block text-xs font-bold text-slate-600">Start Time</label>
                    <input name="start_time" type="time" required value="09:00"
                        class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-bold text-slate-600">End Time</label>
                    <input name="end_time" type="time" required value="15:00"
                        class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="mb-1 block text-xs font-bold text-slate-600">Slot Duration (min)</label>
                    <select name="slot_duration_minutes" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500">
                        <option value="15">15 mins</option>
                        <option value="30" selected>30 mins</option>
                        <option value="45">45 mins</option>
                        <option value="60">60 mins</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-bold text-slate-600">Session Type</label>
                    <select name="session_type" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500">
                        <option value="both">Both (Online &amp; Clinic)</option>
                        <option value="online_only">Online Only</option>
                        <option value="clinic_only">Clinic Only</option>
                    </select>
                </div>
            </div>

            <button id="addScheduleBtn" type="submit"
                class="w-full rounded-xl bg-indigo-600 py-3 text-xs font-extrabold text-white transition hover:bg-indigo-700">
                + Save Schedule Block
            </button>
        </form>
    </div>

    <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm lg:col-span-3">
        <h2 class="text-lg font-extrabold text-slate-900">Your Weekly Schedule</h2>
        <div id="schedulesList" class="mt-4 space-y-3 text-sm text-slate-500">
            Loading schedule...
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/doctor/schedule.js') }}"></script>
@endpush