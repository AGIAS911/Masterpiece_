@extends('guardian.layouts.app')

@section('title', 'Subscriptions — Tawazun')

@section('guardian-content')
<div class="space-y-6">
    <div class="rounded-3xl bg-gradient-to-r from-indigo-600 to-violet-700 p-6 text-white shadow-lg shadow-indigo-200/60">
        <p class="text-xs font-bold uppercase tracking-wider text-indigo-200">Platform Family Subscription</p>
        <div class="mt-2 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <h1 id="currentPlanName" class="text-2xl font-extrabold">Free Family Plan</h1>
                <p id="currentPlanDetails" class="mt-1 text-xs text-indigo-100">Loading usage &amp; limits...</p>
            </div>
            <span id="currentPlanBadge" class="inline-flex w-fit rounded-full bg-white/20 px-4 py-1.5 text-xs font-extrabold">Active</span>
        </div>
    </div>

    <section class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-extrabold text-slate-900">Doctor Monthly Care Subscriptions</h2>
                <p class="mt-0.5 text-xs font-medium text-slate-500">All monthly follow-up subscriptions with pediatric specialists, Stripe payments, and cancellations in one place.</p>
            </div>
            <a href="{{ route('guardian.doctors') }}"
                class="rounded-xl border border-indigo-200 bg-indigo-50 px-3.5 py-2 text-xs font-extrabold text-indigo-700 hover:bg-indigo-100">
                Go to Doctors →
            </a>
        </div>

        <div id="plansCareSubsList" class="mt-4 space-y-3">
            <p class="rounded-2xl bg-slate-50 py-4 text-center text-xs font-semibold text-slate-400">Loading doctor subscriptions...</p>
        </div>
    </section>

    <div class="grid gap-6 md:grid-cols-2">
        <div class="flex flex-col justify-between rounded-3xl border border-slate-200 bg-white p-7 shadow-sm">
            <div>
                <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-extrabold text-slate-600">Starter</span>
                <h2 class="mt-4 text-2xl font-extrabold text-slate-900">Free Plan</h2>
                <p class="mt-1 text-3xl font-extrabold text-indigo-600">0 <span class="text-sm font-semibold text-slate-400">JOD / month</span></p>
                <ul class="mt-5 space-y-2.5 text-sm text-slate-600">
                    <li>✓ <strong>1 Diabetic Child</strong> Profile + Kids Hero World</li>
                    <li>✓ <strong>2 AI Meal Analyses</strong> per day</li>
                    <li>✓ <strong>14-Day</strong> Health Log History</li>
                    <li>✓ Pediatric Doctor Follow-up Directory</li>
                    <li class="text-slate-400">✕ Smart Critical Alerts &amp; Basal Reminders</li>
                    <li class="text-slate-400">✕ End-of-Day &amp; Weekly AI Summaries</li>
                    <li class="text-slate-400">✕ PDF Health Reports Export</li>
                </ul>
            </div>
            <button type="button" disabled
                class="mt-6 w-full rounded-2xl border border-slate-200 bg-slate-50 py-3 text-xs font-extrabold text-slate-400">
                Included by Default
            </button>
        </div>

        <div class="flex flex-col justify-between rounded-3xl border-2 border-indigo-600 bg-white p-7 shadow-xl shadow-indigo-100">
            <div>
                <div class="flex items-center justify-between">
                    <span class="rounded-full bg-indigo-100 px-3 py-1 text-xs font-extrabold text-indigo-700">Recommended</span>
                    <span class="text-xs font-bold text-cyan-600">Most Popular</span>
                </div>
                <h2 class="mt-4 text-2xl font-extrabold text-slate-900">Family Care</h2>
                <p class="mt-1 text-3xl font-extrabold text-indigo-600">6 <span class="text-sm font-semibold text-slate-400">JOD / month</span></p>
                <ul class="mt-5 space-y-2.5 text-sm text-slate-700">
                    <li>✓ Up to <strong>4 Children</strong> under one Guardian account</li>
                    <li>✓ <strong>15 AI Meal Analyses</strong> per day (Text &amp; Vision)</li>
                    <li>✓ <strong>Unlimited</strong> Health Log History &amp; Daily Timeline</li>
                    <li>✓ <strong>Smart Family Alerts</strong> (Hypo/Hyper &amp; Missed Basal)</li>
                    <li>✓ Full <strong>End-of-Day &amp; Weekly AI Summaries</strong></li>
                    <li>✓ <strong>PDF Export</strong> &amp; Full Kids Hero World Access</li>
                </ul>
            </div>
            <button id="upgradePlanBtn" type="button"
                class="mt-6 w-full rounded-2xl bg-indigo-600 py-3.5 text-xs font-extrabold text-white shadow-md shadow-indigo-200 transition hover:bg-indigo-700">
                Upgrade to Family Care
            </button>
            <button id="cancelPlanBtn" type="button"
                class="mt-2.5 hidden w-full rounded-2xl border border-rose-200 bg-rose-50 py-2.5 text-xs font-extrabold text-rose-600 transition hover:bg-rose-100">
                Cancel Subscription (Keep access until end of month)
            </button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/guardian/plans.js') }}"></script>
@endpush