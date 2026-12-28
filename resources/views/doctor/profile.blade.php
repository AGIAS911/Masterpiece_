@extends('doctor.layouts.app')

@section('title', 'Clinical Profile — Tawazun')

@section('doctor-content')
<div class="mx-auto max-w-3xl">
    <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm sm:p-8">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
            <div>
                <h1 class="text-xl font-extrabold text-slate-900">Doctor Clinical Profile</h1>
                <p class="mt-0.5 text-xs text-slate-500">Set your fixed monthly care fee per child, consultation fees, clinic address, and bio.</p>
            </div>
            <a href="{{ route('doctor.plans') }}"
                class="rounded-xl border border-indigo-200 bg-indigo-50 px-3.5 py-2 text-xs font-extrabold text-indigo-700 hover:bg-indigo-100">
                Manage Clinic Plan →
            </a>
        </div>

        <form id="doctorProfileForm" class="mt-5 space-y-4">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs font-bold text-slate-600">Specialization</label>
                    <input name="specialization" id="profSpec" type="text" required
                        class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-bold text-slate-600">Experience (Years)</label>
                    <input name="experience_years" id="profExp" type="number" min="0" max="60"
                        class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500">
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs font-bold text-indigo-700">Monthly Care Fee / Child (JOD) *</label>
                    <input name="monthly_care_fee" id="profMonthlyFee" type="number" step="0.5" min="0" required placeholder="e.g. 25"
                        class="w-full rounded-xl border-2 border-indigo-200 bg-indigo-50/40 px-3.5 py-2.5 text-sm font-bold text-indigo-900 outline-none focus:border-indigo-500">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-bold text-slate-600">Consultation Mode</label>
                    <select name="consultation_mode" id="profMode" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500">
                        <option value="both">Both</option>
                        <option value="online_only">Online Only</option>
                        <option value="clinic_only">Clinic Only</option>
                    </select>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs font-bold text-slate-600">Online Visit Fee (JOD)</label>
                    <input name="online_fee" id="profOnlineFee" type="number" step="0.5" min="0"
                        class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-bold text-slate-600">Clinic Visit Fee (JOD)</label>
                    <input name="clinic_fee" id="profClinicFee" type="number" step="0.5" min="0"
                        class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500">
                </div>
            </div>

            <div>
                <label class="mb-1 block text-xs font-bold text-slate-600">Clinic Address</label>
                <input name="clinic_address" id="profAddress" type="text" placeholder="Amman — Khalda Medical Center"
                    class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500">
            </div>

            <div>
                <label class="mb-1 block text-xs font-bold text-slate-600">Bio</label>
                <textarea name="bio" id="profBio" rows="4" placeholder="Brief clinical background..."
                    class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500"></textarea>
            </div>

            <div class="pt-2">
                <button id="saveProfileBtn" type="submit"
                    class="rounded-xl bg-indigo-600 px-6 py-3 text-xs font-extrabold text-white shadow-sm transition hover:bg-indigo-700">
                    Save Profile Changes
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/doctor/profile.js') }}"></script>
@endpush