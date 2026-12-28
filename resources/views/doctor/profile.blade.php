@extends('doctor.layouts.app')

@section('title', 'Profile & Plan — Tawazun')

@section('doctor-content')
<div class="grid gap-6 lg:grid-cols-5">
    <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm lg:col-span-3">
        <h2 class="text-lg font-extrabold text-slate-900">Doctor Clinical Profile</h2>
        <p class="mt-0.5 text-xs text-slate-500">Set your fixed monthly care fee per child, consultation fees, clinic address, and bio.</p>

        <form id="doctorProfileForm" class="mt-4 space-y-3.5">
            <div class="grid gap-3 sm:grid-cols-2">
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

            <div class="grid gap-3 sm:grid-cols-2">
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

            <div class="grid gap-3 sm:grid-cols-2">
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
                <textarea name="bio" id="profBio" rows="3" placeholder="Brief clinical background..."
                    class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500"></textarea>
            </div>

            <button id="saveProfileBtn" type="submit"
                class="rounded-xl bg-indigo-600 px-6 py-2.5 text-xs font-extrabold text-white transition hover:bg-indigo-700">
                Save Profile Changes
            </button>
        </form>
    </div>

    <div class="space-y-4 lg:col-span-2">
        <div class="rounded-3xl bg-gradient-to-br from-indigo-600 to-violet-700 p-6 text-white shadow-lg shadow-indigo-200/60">
            <p class="text-[11px] font-bold uppercase tracking-wider text-indigo-200">Doctor Plan Status</p>
            <h3 id="docPlanName" class="mt-1 text-2xl font-extrabold">Loading...</h3>
            <p id="docPlanMeta" class="mt-1 text-xs text-indigo-100">Checking subscription limits...</p>
            <span id="docPlanBadge" class="mt-3 inline-flex rounded-full bg-white/20 px-3 py-1 text-xs font-extrabold">—</span>
        </div>

        <div id="docPlansContainer" class="space-y-3"></div>

        <button id="docCancelPlanBtn" type="button"
            class="hidden w-full rounded-2xl border border-rose-200 bg-rose-50 py-2.5 text-xs font-extrabold text-rose-600 transition hover:bg-rose-100">
            Cancel Subscription (Keep access until end of month)
        </button>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/doctor/profile.js') }}"></script>
@endpush