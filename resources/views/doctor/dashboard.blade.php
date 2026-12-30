@extends('doctor.layouts.app')

@section('title', 'My Patients — Tawazun')

@section('doctor-content')
<div class="space-y-5">
    <section class="grid gap-3.5 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-200/80 bg-white px-5 py-4 shadow-sm">
            <p class="text-[11px] font-bold uppercase tracking-wide text-slate-400">Active Patients</p>
            <p id="kpiPatients" class="mt-1 text-2xl font-extrabold text-indigo-600">—</p>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white px-5 py-4 shadow-sm">
            <p class="text-[11px] font-bold uppercase tracking-wide text-slate-400">Pending Requests</p>
            <a href="{{ route('doctor.requests') }}" id="kpiPendingRequests" class="mt-1 block text-2xl font-extrabold text-amber-600 hover:underline">—</a>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white px-5 py-4 shadow-sm">
            <p class="text-[11px] font-bold uppercase tracking-wide text-slate-400">Radar Alerts</p>
            <p id="kpiAlerts" class="mt-1 text-2xl font-extrabold text-rose-600">0</p>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white px-5 py-4 shadow-sm">
            <p class="text-[11px] font-bold uppercase tracking-wide text-slate-400">Active Plan</p>
            <a href="{{ route('doctor.plans') }}" id="kpiPlan" class="mt-1 block truncate text-lg font-extrabold text-slate-900 hover:text-indigo-700">Loading...</a>
        </div>
    </section>

    <section id="radarSection" class="hidden rounded-3xl border border-rose-200 bg-rose-50/70 p-4 sm:p-5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-extrabold text-rose-800">Critical Patient Radar (Last 48h)</h2>
                <p class="text-[11px] font-medium text-rose-600">Click any alert to jump straight into that child's file.</p>
            </div>
            <span class="rounded-full bg-rose-100 px-3 py-1 text-[10px] font-extrabold uppercase text-rose-700">Pro Radar</span>
        </div>
        <div id="radarList" class="mt-3 grid gap-2.5 sm:grid-cols-2 lg:grid-cols-3"></div>
    </section>

    <section id="radarLockedSection" class="hidden rounded-3xl border border-amber-200 bg-amber-50/80 p-4 sm:p-5">
        <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
            <div>
                <h2 class="text-sm font-extrabold text-amber-900">Critical Patient Radar is Locked</h2>
                <p class="mt-0.5 text-xs font-medium text-amber-800">Upgrade to Clinic Pro or Medical Center to auto-detect hypo/hyper spikes, repeated highs, and missed basal insulin.</p>
            </div>
            <a href="{{ route('doctor.plans') }}"
                class="inline-flex shrink-0 items-center justify-center rounded-xl bg-indigo-600 px-4 py-2 text-xs font-extrabold text-white shadow-sm hover:bg-indigo-700">
                Upgrade Plan →
            </a>
        </div>
    </section>

    <div class="grid items-start gap-5 lg:grid-cols-12">
        <aside class="rounded-3xl border border-slate-200/80 bg-white p-4 shadow-sm lg:sticky lg:top-20 lg:col-span-4 xl:col-span-3">
            <div class="flex items-center justify-between gap-2">
                <h1 class="text-sm font-extrabold text-slate-900">My Patients</h1>
                <span id="patientsCountPill" class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-[11px] font-extrabold text-indigo-700">0</span>
            </div>

            <input id="patientSearch" type="text" placeholder="Search child or parent..."
                class="mt-3 w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2 text-xs font-medium outline-none focus:border-indigo-500 focus:bg-white">

            <div id="patientsList" class="mt-3 max-h-[68vh] space-y-2 overflow-y-auto pr-0.5">
                <div class="rounded-2xl border border-dashed border-slate-200 p-4 text-center text-xs text-slate-400">
                    Loading patients...
                </div>
            </div>
        </aside>

        <div class="space-y-5 lg:col-span-8 xl:col-span-9">
            <div id="patientEmptyState" class="rounded-3xl border border-dashed border-slate-200 bg-white p-12 text-center">
                <p class="text-sm font-extrabold text-slate-700">Select a patient from the list</p>
                <p class="mt-1 text-xs text-slate-500">Review their daily glucose-to-meal timeline, parent contact info, clinical profile, and treatment plans.</p>
            </div>

            <section id="patientWorkspace" class="hidden space-y-5">
                <div class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-sm">
                    <div class="bg-gradient-to-r from-indigo-600 via-indigo-700 to-cyan-600 p-5 text-white">
                        <div class="flex flex-col justify-between gap-4 md:flex-row md:items-center">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 id="activePatientName" class="text-xl font-extrabold sm:text-2xl"></h2>
                                    <span id="activePatientAgeGender" class="rounded-full bg-white/15 px-2.5 py-0.5 text-[11px] font-bold"></span>
                                    <span id="activePatientType" class="rounded-full bg-white/20 px-2.5 py-0.5 text-[11px] font-bold uppercase"></span>
                                    <span id="activePatientRegimen" class="rounded-full bg-cyan-400/25 px-2.5 py-0.5 text-[11px] font-bold uppercase"></span>
                                </div>
                                <p id="activePatientMeta" class="mt-1.5 text-xs font-medium text-indigo-100"></p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <button id="openBonusXpBtn" type="button"
                                    class="rounded-xl bg-amber-400 px-3.5 py-2 text-xs font-extrabold text-slate-900 shadow-sm transition hover:bg-amber-300">
                                    ★ Bonus XP
                                </button>
                                <button id="quickAiBriefBtn" type="button"
                                    class="rounded-xl bg-white px-3.5 py-2 text-xs font-extrabold text-indigo-700 transition hover:bg-indigo-50">
                                    AI Brief
                                </button>
                                <button id="endCareBtn" type="button"
                                    class="rounded-xl border border-white/30 bg-rose-500/85 px-3 py-2 text-xs font-extrabold text-white transition hover:bg-rose-600">
                                    End Care
                                </button>
                            </div>
                        </div>
                    </div>

                    <div id="activeGuardianBar" class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 bg-slate-50/70 px-5 py-3 text-xs"></div>

                    <div id="quickStatsStrip" class="grid grid-cols-2 gap-3 p-4 sm:grid-cols-4"></div>
                </div>

                <div id="patientAlertsBanner" class="hidden space-y-2"></div>

                <div class="flex flex-wrap gap-1.5 rounded-2xl bg-slate-200/60 p-1">
                    <button data-tab="logs" class="doc-tab-btn rounded-xl bg-white px-4 py-2 text-xs font-extrabold text-indigo-700 shadow-sm">Daily Timeline &amp; Logs</button>
                    <button data-tab="clinical" class="doc-tab-btn rounded-xl px-4 py-2 text-xs font-bold text-slate-600 hover:text-indigo-700">Child &amp; Clinical Profile</button>
                    <button data-tab="plan" class="doc-tab-btn rounded-xl px-4 py-2 text-xs font-bold text-slate-600 hover:text-indigo-700">Treatment Plans</button>
                    <button data-tab="ai" class="doc-tab-btn rounded-xl px-4 py-2 text-xs font-bold text-slate-600 hover:text-indigo-700">AI Pre-Visit Brief</button>
                </div>

                <div id="doc-tab-logs" class="doc-tab-panel space-y-4">
                    <div class="flex flex-wrap gap-2">
                        <button data-logtype="timeline" class="doc-log-filter rounded-xl bg-indigo-600 px-3.5 py-1.5 text-xs font-bold text-white">Daily Timeline</button>
                        <button data-logtype="glucose" class="doc-log-filter rounded-xl border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-bold text-slate-600">Glucose</button>
                        <button data-logtype="meals" class="doc-log-filter rounded-xl border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-bold text-slate-600">Meals &amp; Carbs</button>
                        <button data-logtype="insulin" class="doc-log-filter rounded-xl border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-bold text-slate-600">Insulin Doses</button>
                        <button data-logtype="weight" class="doc-log-filter rounded-xl border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-bold text-slate-600">Weight History</button>
                    </div>

                    <div id="docLogsContainer" class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm">
                        <p class="text-sm text-slate-400">Select a view to inspect patient records.</p>
                    </div>
                </div>

                <div id="doc-tab-clinical" class="doc-tab-panel hidden grid gap-5 xl:grid-cols-5">
                    <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm xl:col-span-3">
                        <h3 class="text-base font-extrabold text-slate-900">Doctor-Managed Clinical Profile</h3>
                        <p class="mt-0.5 text-xs text-slate-500">Update official diagnosis, latest lab HbA1c, and growth metrics. Updating weight logs today's entry automatically.</p>

                        <form id="clinicalProfileForm" class="mt-4 space-y-4">
                            <div class="grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label class="mb-1 block text-xs font-bold text-slate-600">Diabetes Type *</label>
                                    <select name="diabetes_type" required class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500">
                                        <option value="type1">Type 1 Diabetes</option>
                                        <option value="type2">Type 2 Diabetes</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-bold text-slate-600">Latest HbA1c (%)</label>
                                    <input name="hba1c_latest" type="number" step="0.1" min="3" max="20" placeholder="e.g. 7.1"
                                        class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500">
                                </div>
                            </div>

                            <div class="grid gap-3 sm:grid-cols-3">
                                <div>
                                    <label class="mb-1 block text-xs font-bold text-slate-600">Height (cm)</label>
                                    <input name="height_cm" type="number" step="0.1" min="50" max="220" placeholder="e.g. 132"
                                        class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500">
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-bold text-slate-600">Current Weight (kg)</label>
                                    <input name="current_weight" type="number" step="0.1" min="8" max="200" placeholder="e.g. 29.5"
                                        class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500">
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-bold text-slate-600">Target Weight (kg)</label>
                                    <input name="target_weight" type="number" step="0.1" min="8" max="200" placeholder="e.g. 31"
                                        class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500">
                                </div>
                            </div>

                            <button id="saveClinicalBtn" type="submit"
                                class="w-full rounded-xl bg-indigo-600 py-3 text-xs font-extrabold text-white shadow-sm transition hover:bg-indigo-700">
                                Save Clinical Profile
                            </button>
                        </form>
                    </div>

                    <div class="space-y-4 xl:col-span-2">
                        <div class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm">
                            <h3 class="text-sm font-extrabold text-slate-900">Child &amp; Guardian Details</h3>
                            <div id="guardianDetailsBox" class="mt-3 space-y-2 text-xs"></div>
                        </div>

                        <div class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm">
                            <h3 class="text-sm font-extrabold text-slate-900">Recent Weight Records</h3>
                            <div id="clinicalWeightList" class="mt-3 space-y-2 text-xs text-slate-500">
                                No weight records yet.
                            </div>
                        </div>
                    </div>
                </div>

                <div id="doc-tab-plan" class="doc-tab-panel hidden grid gap-5 xl:grid-cols-5">
                    <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm xl:col-span-3">
                        <h3 class="text-base font-extrabold text-slate-900">Create / Update Treatment Plan</h3>
                        <p class="mt-0.5 text-xs text-slate-500">Saving activates this plan and syncs nutrition goals, glucose targets, and insulin ratios to the child's profile.</p>

                        <form id="treatmentPlanForm" class="mt-4 space-y-3.5">
                            <div>
                                <label class="mb-1 block text-xs font-bold text-slate-600">Plan Title *</label>
                                <input name="title" type="text" required placeholder="e.g. Type 1 Basal-Bolus Adjustment"
                                    class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500">
                            </div>

                            <div>
                                <label class="mb-1 block text-xs font-bold text-slate-600">Clinical Instructions *</label>
                                <textarea name="instructions" rows="3" required placeholder="Check glucose before meals & bedtime. Treat hypo (<70) with 15g fast carbs."
                                    class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500"></textarea>
                            </div>

                            <div class="grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label class="mb-1 block text-xs font-bold text-slate-600">Insulin Regimen *</label>
                                    <select name="insulin_regimen" required class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500">
                                        <option value="none">None</option>
                                        <option value="basal_only">Basal Only</option>
                                        <option value="premixed">Premixed</option>
                                        <option value="basal_bolus" selected>Basal-Bolus</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-bold text-slate-600">Insulin Timing *</label>
                                    <select name="insulin_timing" required class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500">
                                        <option value="before_meal">Before Meal</option>
                                        <option value="after_meal">After Meal</option>
                                    </select>
                                </div>
                            </div>

                            <div class="grid gap-3 sm:grid-cols-3">
                                <div>
                                    <label class="mb-1 block text-xs font-bold text-slate-600">ICR (g carbs / 1u)</label>
                                    <input name="insulin_carb_ratio" type="number" step="0.5" min="1" max="100" placeholder="15"
                                        class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500">
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-bold text-slate-600">ISF (mg/dL / 1u)</label>
                                    <input name="insulin_sensitivity_factor" type="number" step="1" min="5" max="300" placeholder="50"
                                        class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500">
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-bold text-slate-600">Target Glucose</label>
                                    <input name="target_glucose" type="number" min="70" max="200" value="110"
                                        class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500">
                                </div>
                            </div>

                            <div class="grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label class="mb-1 block text-xs font-bold text-slate-600">Basal Units</label>
                                    <input name="basal_dose_units" type="number" step="0.5" min="0" max="150" placeholder="8.5"
                                        class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500">
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-bold text-slate-600">Basal Time</label>
                                    <input name="basal_time" type="time" value="21:00"
                                        class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500">
                                </div>
                            </div>

                            <div class="grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label class="mb-1 block text-xs font-bold text-slate-600">Daily Carb Goal (g)</label>
                                    <input name="daily_carb_goal" type="number" min="20" max="800" placeholder="150"
                                        class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500">
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-bold text-slate-600">Daily Calorie Goal (kcal)</label>
                                    <input name="daily_calorie_goal" type="number" min="500" max="6000" placeholder="1600"
                                        class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500">
                                </div>
                            </div>

                            <button id="savePlanBtn" type="submit"
                                class="w-full rounded-xl bg-indigo-600 py-3 text-xs font-extrabold text-white shadow-sm transition hover:bg-indigo-700">
                                Save &amp; Activate Treatment Plan
                            </button>
                        </form>
                    </div>

                    <div class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm xl:col-span-2">
                        <h3 class="text-sm font-extrabold text-slate-900">Active &amp; Previous Plans</h3>
                        <div id="plansHistory" class="mt-3 space-y-3 text-xs text-slate-500">
                            Loading plans...
                        </div>
                    </div>
                </div>

                <div id="doc-tab-ai" class="doc-tab-panel hidden">
                    <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h3 class="text-base font-extrabold text-slate-900">AI Pre-Visit Clinical Brief</h3>
                                <p class="mt-0.5 text-xs text-slate-500">Summarizes glucose variability, hypo/hyper spikes, meal carbs, and insulin adherence.</p>
                            </div>
                            <button id="generateBriefBtn" type="button"
                                class="rounded-xl bg-cyan-600 px-4 py-2.5 text-xs font-extrabold text-white transition hover:bg-cyan-700">
                                Generate Clinical Brief
                            </button>
                        </div>
                        <div id="aiBriefBox" class="mt-4 whitespace-pre-line rounded-2xl bg-slate-50 p-5 text-xs leading-relaxed text-slate-700">
                            Click "Generate Clinical Brief" to analyze this child's recent clinical records.
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </div>
</div>
@endsection

@section('doctor-modals')
<div id="bonusXpModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
    <div class="w-full max-w-md rounded-3xl bg-white p-6 shadow-2xl">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div>
                <h2 class="text-lg font-extrabold text-slate-900">Send Bonus XP Gift Box</h2>
                <p class="text-[11px] text-slate-500">Appears as an interactive gift box inside the child's Kids World.</p>
            </div>
            <button id="closeBonusModalBtn" type="button" class="text-sm font-bold text-slate-400 hover:text-slate-700">✕</button>
        </div>

        <form id="bonusXpForm" class="mt-4 space-y-3.5">
            <div>
                <label class="mb-1 block text-xs font-bold text-slate-600">Bonus XP Points *</label>
                <input name="points" type="number" min="10" max="500" value="50" required
                    class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500">
            </div>
            <div>
                <label class="mb-1 block text-xs font-bold text-slate-600">Encouraging Message *</label>
                <textarea name="message" rows="3" required placeholder="Amazing job checking your sugar before every meal this week, Hero!"
                    class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button id="cancelBonusModalBtn" type="button" class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-bold text-slate-600">Cancel</button>
                <button id="sendBonusBtn" type="submit" class="rounded-xl bg-amber-400 px-5 py-2 text-xs font-extrabold text-slate-900 hover:bg-amber-300">Send Gift ★</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/doctor/patients.js') }}"></script>
@endpush