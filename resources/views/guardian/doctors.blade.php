@extends('guardian.layouts.app')

@section('title', 'My Doctor — Tawazun')

@section('guardian-content')
<div class="space-y-6">
    <div class="flex flex-col gap-4 rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 id="doctorsPageTitle" class="text-xl font-extrabold text-slate-900">Pediatric Specialists</h1>
            <p id="doctorsPageSubtitle" class="mt-0.5 text-xs font-medium text-slate-500">Manage your child's follow-up doctor, track care requests, or browse available specialists.</p>
        </div>

        <div class="flex flex-wrap items-center gap-1.5 rounded-2xl bg-slate-100 p-1">
            <button type="button" data-doc-tab="my"
                class="doc-tab-btn inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 text-xs font-bold text-slate-600 transition hover:text-indigo-700">
                <span>My Doctor</span>
                <span id="tabMyCount" class="hidden rounded-full bg-emerald-100 px-1.5 py-0.5 text-[10px] font-extrabold text-emerald-700">0</span>
            </button>
            <button type="button" data-doc-tab="requests"
                class="doc-tab-btn inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 text-xs font-bold text-slate-600 transition hover:text-indigo-700">
                <span>Care Requests</span>
                <span id="tabReqCount" class="hidden rounded-full bg-amber-100 px-1.5 py-0.5 text-[10px] font-extrabold text-amber-800">0</span>
            </button>
            <button type="button" data-doc-tab="browse"
                class="doc-tab-btn rounded-xl px-3.5 py-2 text-xs font-bold text-slate-600 transition hover:text-indigo-700">
                Browse Doctors
            </button>
        </div>
    </div>

    <section id="doc-panel-my" class="doc-panel hidden space-y-4">
        <div id="myDoctorsList" class="grid gap-5 md:grid-cols-2">
            <div class="col-span-full rounded-3xl border border-dashed border-slate-200 bg-white p-8 text-center text-sm text-slate-400">
                Loading your active doctor...
            </div>
        </div>
    </section>

    <section id="doc-panel-requests" class="doc-panel hidden space-y-4">
        <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">Doctor Care Requests</h2>
                    <p class="mt-0.5 text-xs font-medium text-slate-500">Requests awaiting doctor review or ready for Stripe checkout.</p>
                </div>
                <button id="refreshCareSubsBtn" type="button"
                    class="rounded-xl border border-slate-200 px-3 py-1.5 text-xs font-bold text-slate-600 hover:bg-slate-50">
                    Refresh
                </button>
            </div>
            <div id="careRequestsList" class="mt-4 space-y-3">
                <p class="rounded-2xl bg-slate-50 py-4 text-center text-xs font-semibold text-slate-400">Loading requests...</p>
            </div>
        </div>
    </section>

    <section id="doc-panel-browse" class="doc-panel hidden space-y-5">
        <div class="flex flex-col gap-3 rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-base font-extrabold text-slate-900">Available Pediatric Specialists</h2>
                <p class="mt-0.5 text-xs font-medium text-slate-500">View doctor profiles, check their fixed monthly fee per child, and send a follow-up request.</p>
            </div>
            <input id="doctorSearch" type="text" placeholder="Search by name or specialty..."
                class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-medium outline-none focus:border-indigo-500 sm:w-72">
        </div>

        <div id="doctorsGrid" class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
            <div class="col-span-full rounded-3xl border border-dashed border-slate-200 bg-white p-8 text-center text-sm text-slate-400">
                Loading available doctors...
            </div>
        </div>
    </section>
</div>
@endsection

@section('guardian-modals')
<div id="doctorProfileModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
    <div class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-3xl bg-white p-6 shadow-2xl">
        <div class="flex items-start justify-between border-b border-slate-100 pb-4">
            <div>
                <h2 id="profileDocName" class="text-xl font-extrabold text-slate-900"></h2>
                <p id="profileDocSpec" class="mt-0.5 text-xs font-bold text-indigo-600"></p>
            </div>
            <button id="closeProfileModalBtn" type="button" class="text-sm font-bold text-slate-400 hover:text-slate-700">✕</button>
        </div>

        <div class="mt-4 space-y-4">
            <div class="grid gap-3 sm:grid-cols-3">
                <div class="rounded-2xl bg-slate-50 p-3">
                    <p class="text-[11px] font-bold text-slate-500">Experience</p>
                    <p id="profileDocExp" class="mt-0.5 text-sm font-extrabold text-slate-900"></p>
                </div>
                <div class="rounded-2xl bg-slate-50 p-3">
                    <p class="text-[11px] font-bold text-slate-500">Care Mode</p>
                    <p id="profileDocMode" class="mt-0.5 text-sm font-extrabold capitalize text-slate-900"></p>
                </div>
                <div class="rounded-2xl bg-indigo-50 p-3">
                    <p class="text-[11px] font-bold text-indigo-600">Monthly Fee / Child</p>
                    <p id="profileDocFee" class="mt-0.5 text-sm font-extrabold text-indigo-700"></p>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-100 bg-slate-50/70 p-4">
                <p class="text-xs font-extrabold text-slate-700">About the Doctor</p>
                <p id="profileDocBio" class="mt-1 text-xs leading-relaxed text-slate-600"></p>
                <p id="profileDocAddress" class="mt-2 text-[11px] font-semibold text-slate-500"></p>
            </div>

            <div id="careRequestError" class="hidden rounded-2xl border border-rose-200 bg-rose-50 p-3 text-xs font-bold text-rose-700"></div>

            <form id="careRequestForm" class="space-y-4 border-t border-slate-100 pt-4">
                <input type="hidden" name="doctor_id" id="careDoctorId">

                <div>
                    <label class="mb-2 block text-xs font-extrabold text-slate-700">Select Child(ren) for Monthly Follow-up *</label>
                    <div id="careChildrenCheckboxes" class="grid gap-2 sm:grid-cols-2"></div>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-bold text-slate-600">Note for the Doctor (Optional)</label>
                    <textarea id="careGuardianNote" name="guardian_note" rows="2"
                        placeholder="Mention any goals, recent HbA1c notes, or questions..."
                        class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500"></textarea>
                </div>

                <div class="rounded-2xl border border-indigo-100 bg-indigo-50/60 p-4">
                    <div class="flex items-center justify-between text-xs font-bold text-slate-600">
                        <span id="carePriceBreakdown">0 children selected</span>
                        <span id="careEstimatedTotal" class="text-base font-extrabold text-indigo-700">0 JOD / mo</span>
                    </div>
                    <p class="mt-1.5 text-[11px] font-medium text-slate-500">
                        No payment is charged now. The doctor reviews your child's profile first, may apply a custom discount, and then Stripe checkout unlocks.
                    </p>
                </div>

                <div class="flex justify-end gap-2">
                    <button id="cancelProfileModalBtn" type="button" class="rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-600">Close</button>
                    <button id="submitCareRequestBtn" type="submit" class="rounded-xl bg-indigo-600 px-5 py-2.5 text-xs font-extrabold text-white hover:bg-indigo-700 disabled:opacity-60">
                        Send Care Request
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/guardian/doctors.js') }}"></script>
@endpush