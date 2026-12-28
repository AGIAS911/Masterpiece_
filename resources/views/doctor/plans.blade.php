@extends('doctor.layouts.app')

@section('title', 'Clinic Subscriptions — Tawazun')

@section('doctor-content')
<div class="space-y-6">
    <div class="rounded-3xl bg-gradient-to-r from-indigo-600 to-violet-700 p-6 text-white shadow-lg shadow-indigo-200/60">
        <p class="text-xs font-bold uppercase tracking-wider text-indigo-200">Active Clinic Subscription</p>
        <div class="mt-2 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <h1 id="docPlanName" class="text-2xl font-extrabold">Loading...</h1>
                <p id="docPlanMeta" class="mt-1 text-xs text-indigo-100">Checking your clinic limits and billing cycle...</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <span id="docPlanBadge" class="inline-flex rounded-full bg-white/20 px-4 py-1.5 text-xs font-extrabold">—</span>
                <button id="docCancelPlanBtn" type="button"
                    class="hidden rounded-xl border border-white/30 bg-rose-500/90 px-4 py-2 text-xs font-extrabold text-white transition hover:bg-rose-600">
                    Cancel Subscription
                </button>
            </div>
        </div>
    </div>

    <div>
        <h2 class="text-lg font-extrabold text-slate-900">Available Clinic Plans</h2>
        <p class="mt-0.5 text-xs font-medium text-slate-500">Compare patient capacity, AI clinical tools, and radar alerts across all doctor plans.</p>
    </div>

    <div id="docPlansContainer" class="grid gap-6 md:grid-cols-2 lg:grid-cols-4">
        <div class="col-span-full rounded-3xl border border-dashed border-slate-200 bg-white p-8 text-center text-sm text-slate-400">
            Loading clinic plans...
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/doctor/plans.js') }}"></script>
@endpush