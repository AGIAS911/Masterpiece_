@extends('guardian.layouts.app')

@section('title', 'My Children — Tawazun')

@section('guardian-content')
<div class="space-y-5">
    <section class="grid gap-3.5 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-200/80 bg-white px-5 py-4 shadow-sm">
            <p class="text-[11px] font-bold uppercase tracking-wide text-slate-400">My Children</p>
            <p id="kpiChildren" class="mt-1 text-2xl font-extrabold text-indigo-600">—</p>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white px-5 py-4 shadow-sm">
            <p class="text-[11px] font-bold uppercase tracking-wide text-slate-400">Pending Verifications</p>
            <p id="kpiPendingCount" class="mt-1 text-2xl font-extrabold text-amber-600">0</p>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white px-5 py-4 shadow-sm">
            <p class="text-[11px] font-bold uppercase tracking-wide text-slate-400">Smart Family Alerts</p>
            <p id="kpiFamilyAlerts" class="mt-1 text-2xl font-extrabold text-rose-600">0</p>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white px-5 py-4 shadow-sm">
            <p class="text-[11px] font-bold uppercase tracking-wide text-slate-400">Family Plan</p>
            <a href="{{ route('guardian.plans') }}" id="kpiGuardianPlan" class="mt-1 block truncate text-lg font-extrabold text-slate-900 hover:text-indigo-700">Loading...</a>
        </div>
    </section>

    <section id="familyAlertsSection" class="hidden rounded-3xl border border-rose-200 bg-rose-50/70 p-4 sm:p-5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-extrabold text-rose-800">Smart Family Alerts (Last 48h)</h2>
                <p class="text-[11px] font-medium text-rose-600">Click any alert to open your child's timeline and details.</p>
            </div>
            <span class="rounded-full bg-rose-100 px-3 py-1 text-[10px] font-extrabold uppercase text-rose-700">Family Care</span>
        </div>
        <div id="familyAlertsList" class="mt-3 grid gap-2.5 sm:grid-cols-2 lg:grid-cols-3"></div>
    </section>

    <section id="familyAlertsLocked" class="hidden rounded-3xl border border-amber-200 bg-amber-50/80 p-4 sm:p-5">
        <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
            <div>
                <h2 class="text-sm font-extrabold text-amber-900">Smart Alerts &amp; AI Reports are Locked</h2>
                <p class="mt-0.5 text-xs font-medium text-amber-800">Upgrade to Family Care to unlock real-time hypo/hyper alerts, missed basal reminders, and End-of-Day AI reports.</p>
            </div>
            <a href="{{ route('guardian.plans') }}"
                class="inline-flex shrink-0 items-center justify-center rounded-xl bg-indigo-600 px-4 py-2 text-xs font-extrabold text-white shadow-sm hover:bg-indigo-700">
                Upgrade to Family Care →
            </a>
        </div>
    </section>

    <section id="verificationsSection" class="hidden rounded-3xl border border-amber-200/80 bg-white p-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="text-sm font-extrabold text-slate-900">Pending Child Verifications</h2>
                    <span id="pendingVerificationsBadge"
                        class="rounded-full bg-amber-500 px-2.5 py-0.5 text-[10px] font-extrabold text-white">0</span>
                </div>
                <p class="mt-0.5 text-xs font-medium text-slate-500">
                    Confirm accurate entries to award XP, or reject inaccurate ones silently.
                </p>
            </div>
            <button id="refreshVerificationsBtn" type="button"
                class="rounded-xl border border-slate-200 px-3 py-1.5 text-xs font-bold text-slate-600 hover:bg-slate-50">
                Refresh
            </button>
        </div>

        <div id="pendingVerificationsList" class="mt-3 space-y-2.5"></div>
    </section>

    <div class="grid items-start gap-5 lg:grid-cols-12">
        <aside class="rounded-3xl border border-slate-200/80 bg-white p-4 shadow-sm lg:sticky lg:top-20 lg:col-span-4 xl:col-span-3">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <h1 class="text-sm font-extrabold text-slate-900">My Young Heroes</h1>
                    <p id="quotaText" class="text-[11px] font-semibold text-slate-400">Loading...</p>
                </div>
                <button id="openAddChildBtn" type="button"
                    class="rounded-xl bg-indigo-600 px-3 py-1.5 text-xs font-extrabold text-white shadow-sm transition hover:bg-indigo-700">
                    + Add
                </button>
            </div>

            <div id="childrenList" class="mt-3 space-y-2">
                <div class="rounded-2xl border border-dashed border-slate-200 p-4 text-center text-xs text-slate-400">
                    Loading children...
                </div>
            </div>
        </aside>

        <div class="space-y-5 lg:col-span-8 xl:col-span-9">
            <div id="childEmptyState" class="rounded-3xl border border-dashed border-slate-200 bg-white p-12 text-center">
                <p class="text-sm font-extrabold text-slate-700">No child selected yet</p>
                <p class="mt-1 text-xs text-slate-500">Add your child to generate their Kids World Hero Code and track daily glucose, meals, insulin, and doctor plans.</p>
            </div>

            <section id="workspaceSection" class="hidden space-y-5">
                <div class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-sm">
                    <div class="bg-gradient-to-r from-indigo-600 via-indigo-700 to-cyan-600 p-5 text-white">
                        <div class="flex flex-col justify-between gap-4 md:flex-row md:items-center">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 id="activeChildName" class="text-xl font-extrabold sm:text-2xl"></h2>
                                    <span id="activeChildAgeGender" class="rounded-full bg-white/15 px-2.5 py-0.5 text-[11px] font-bold"></span>
                                    <span id="activeChildType" class="rounded-full bg-white/20 px-2.5 py-0.5 text-[11px] font-bold uppercase"></span>
                                </div>
                                <p id="activeChildMeta" class="mt-1.5 text-xs font-medium text-indigo-100"></p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <div class="rounded-xl bg-white/15 px-3.5 py-1.5 backdrop-blur-sm">
                                    <p class="text-[9px] font-bold uppercase tracking-wider text-indigo-100">Hero Code</p>
                                    <p id="activeHeroCode" class="font-mono text-sm font-extrabold tracking-widest"></p>
                                </div>
                                <button id="copyCodeBtn" type="button"
                                    class="rounded-xl bg-white px-3 py-2 text-xs font-extrabold text-indigo-700 transition hover:bg-indigo-50">
                                    Copy
                                </button>
                                <button id="regenCodeBtn" type="button"
                                    class="rounded-xl border border-white/30 bg-white/10 px-3 py-2 text-xs font-bold text-white transition hover:bg-white/20">
                                    Reset
                                </button>
                            </div>
                        </div>
                    </div>

                    <div id="activeDoctorBar" class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 bg-slate-50/70 px-5 py-3 text-xs"></div>

                    <div id="childQuickStats" class="grid grid-cols-2 gap-3 p-4 sm:grid-cols-4"></div>
                </div>

                <div id="childAlertsBanner" class="hidden space-y-2"></div>

                <div class="flex flex-wrap gap-1.5 rounded-2xl bg-slate-200/60 p-1">
                    <button data-tab="logs" class="tab-btn rounded-xl bg-white px-4 py-2 text-xs font-extrabold text-indigo-700 shadow-sm">Daily Timeline &amp; Logs</button>
                    <button data-tab="plan" class="tab-btn rounded-xl px-4 py-2 text-xs font-bold text-slate-600 hover:text-indigo-700">Doctor's Plan &amp; Profile</button>
                    <button data-tab="ai" class="tab-btn rounded-xl px-4 py-2 text-xs font-bold text-slate-600 hover:text-indigo-700">AI Insights &amp; Meal Check</button>
                    <button data-tab="xp" class="tab-btn rounded-xl px-4 py-2 text-xs font-bold text-slate-600 hover:text-indigo-700">XP Coaching</button>
                </div>

                <div id="tab-logs" class="tab-panel space-y-4">
                    <div class="flex flex-wrap gap-2">
                        <button data-logtype="timeline" class="log-filter rounded-xl bg-indigo-600 px-3.5 py-1.5 text-xs font-bold text-white">Daily Timeline</button>
                        <button data-logtype="glucose" class="log-filter rounded-xl border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-bold text-slate-600">Glucose</button>
                        <button data-logtype="meals" class="log-filter rounded-xl border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-bold text-slate-600">Meals &amp; Carbs</button>
                        <button data-logtype="insulin" class="log-filter rounded-xl border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-bold text-slate-600">Insulin Doses</button>
                        <button data-logtype="weight" class="log-filter rounded-xl border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-bold text-slate-600">Weight</button>
                    </div>
                    <div id="logsContainer" class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm">
                        <p class="text-sm text-slate-400">Loading daily activity...</p>
                    </div>
                </div>

                <div id="tab-plan" class="tab-panel hidden grid gap-5 xl:grid-cols-5">
                    <div class="space-y-5 xl:col-span-3">
                        <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm">
                            <h3 class="text-base font-extrabold text-slate-900">Active Doctor Treatment Plan</h3>
                            <p class="mt-0.5 text-xs text-slate-500">Medical goals, insulin regimen, and daily instructions set by your child's doctor.</p>
                            <div id="activeTreatmentPlanBox" class="mt-4"></div>
                        </div>

                        <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm">
                            <h3 class="text-sm font-extrabold text-slate-900">Previous Plans History</h3>
                            <div id="treatmentPlansHistoryBox" class="mt-3 space-y-2.5 text-xs text-slate-500"></div>
                        </div>
                    </div>

                    <div class="space-y-4 xl:col-span-2">
                        <div class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm">
                            <h3 class="text-sm font-extrabold text-slate-900">Clinical Profile (Doctor-Managed)</h3>
                            <p class="mt-0.5 text-[11px] text-slate-400">Updated by your child's doctor during follow-ups.</p>
                            <div id="childClinicalMetricsBox" class="mt-3 space-y-2 text-xs"></div>
                        </div>
                    </div>
                </div>

                <div id="tab-ai" class="tab-panel hidden space-y-5">
                    <div class="rounded-3xl border border-indigo-200/80 bg-white p-6 shadow-sm">
                        <div class="flex flex-col justify-between gap-4 border-b border-slate-100 pb-4 md:flex-row md:items-center">
                            <div>
                                <div class="flex items-center gap-2">
                                    <h3 class="text-base font-extrabold text-slate-900">End-of-Day AI Report &amp; Smart Alerts</h3>
                                    <span class="rounded-full bg-indigo-100 px-2.5 py-0.5 text-[10px] font-extrabold text-indigo-700">Family Care</span>
                                </div>
                                <p class="mt-1 text-xs text-slate-500">Full daily recap of blood sugar, meals, insulin doses, and safety alerts.</p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <input id="dailySummaryDate" type="date"
                                    value="{{ now()->toDateString() }}"
                                    max="{{ now()->toDateString() }}"
                                    class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-700 outline-none focus:border-indigo-500">
                                <button id="dailySummaryBtn" type="button"
                                    class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-extrabold text-white shadow-sm transition hover:bg-indigo-700 disabled:opacity-60">
                                    Generate Daily Report
                                </button>
                            </div>
                        </div>

                        <div id="dailySummaryUpgradeBox" class="mt-4 hidden rounded-2xl border border-amber-200 bg-amber-50 p-4">
                            <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                                <p id="dailySummaryUpgradeText" class="text-xs font-bold text-amber-900"></p>
                                <a href="{{ route('guardian.plans') }}"
                                    class="inline-flex shrink-0 items-center justify-center rounded-xl bg-indigo-600 px-4 py-2 text-xs font-extrabold text-white hover:bg-indigo-700">
                                    Upgrade to Family Care →
                                </a>
                            </div>
                        </div>

                        <div id="dailySummaryResult" class="mt-4 rounded-2xl bg-slate-50 p-5 text-xs leading-relaxed text-slate-600">
                            Pick a date and click <strong>Generate Daily Report</strong> to review your child's full day.
                        </div>
                    </div>

                    <div class="grid gap-5 lg:grid-cols-2">
                        <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm">
                            <h3 class="text-base font-extrabold text-slate-900">AI Meal Analyzer</h3>
                            <p class="mt-1 text-xs text-slate-500">Check carbs &amp; sugar first, then confirm to log for your child.</p>

                            <form id="aiMealForm" class="mt-4 space-y-3.5">
                                <div class="grid grid-cols-2 gap-3">
                                    <select name="meal_type" required class="rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm font-medium outline-none focus:border-indigo-500">
                                        <option value="breakfast">Breakfast</option>
                                        <option value="lunch">Lunch</option>
                                        <option value="dinner">Dinner</option>
                                        <option value="snack">Snack</option>
                                    </select>
                                    <select name="language" class="rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm font-medium outline-none focus:border-indigo-500">
                                        <option value="en" selected>English</option>
                                        <option value="ar">Arabic</option>
                                    </select>
                                </div>

                                <textarea name="food_text" rows="2" placeholder="e.g. Grilled chicken sandwich with apple juice"
                                    class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-medium outline-none focus:border-indigo-500"></textarea>

                                <input name="image" type="file" accept=".jpg,.jpeg,.png,.webp"
                                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-3 file:py-1.5 file:font-bold file:text-indigo-700">

                                <button id="aiMealBtn" type="submit"
                                    class="w-full rounded-xl bg-indigo-600 px-4 py-3 text-xs font-extrabold text-white transition hover:bg-indigo-700">
                                    Check Meal with AI
                                </button>
                            </form>

                            <div id="aiMealResult" class="mt-4 hidden rounded-2xl border border-indigo-100 bg-indigo-50/60 p-4 text-xs text-slate-700"></div>
                        </div>

                        <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm">
                            <div class="flex items-center justify-between gap-2">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <h3 class="text-base font-extrabold text-slate-900">Weekly AI Summary</h3>
                                        <span class="rounded-full bg-indigo-100 px-2 py-0.5 text-[10px] font-extrabold text-indigo-700">Family Care</span>
                                    </div>
                                    <p class="mt-1 text-xs text-slate-500">7-day trend digest across glucose, meals, and insulin.</p>
                                </div>
                                <button id="weeklySummaryBtn" type="button"
                                    class="shrink-0 rounded-xl bg-cyan-600 px-4 py-2 text-xs font-extrabold text-white transition hover:bg-cyan-700 disabled:opacity-60">
                                    Generate
                                </button>
                            </div>
                            <div id="weeklySummaryResult" class="mt-4 rounded-2xl bg-slate-50 p-4 text-xs leading-relaxed text-slate-600">
                                Click "Generate" to analyze the past 7 days of readings and meals.
                            </div>
                        </div>
                    </div>
                </div>

                <div id="tab-xp" class="tab-panel hidden space-y-5">
                    <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm">
                        <h3 class="text-base font-extrabold text-slate-900">Behavior &amp; XP Coaching</h3>
                        <p class="mt-1 text-xs text-slate-500">Deduct XP if your child skipped a glucose check or had an unapproved sugary snack.</p>
                        <form id="deductXpForm" class="mt-4 flex flex-col gap-3 sm:flex-row">
                            <input name="points" type="number" min="5" max="200" required placeholder="XP (e.g. 15)"
                                class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-medium outline-none focus:border-indigo-500 sm:w-36">
                            <input name="message" type="text" required placeholder="Reason (e.g. Skipped pre-lunch check)"
                                class="flex-1 rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-medium outline-none focus:border-indigo-500">
                            <button type="submit"
                                class="rounded-xl bg-rose-600 px-5 py-2.5 text-xs font-extrabold text-white transition hover:bg-rose-700">
                                Deduct XP
                            </button>
                        </form>
                    </div>

                    <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm">
                        <h3 class="text-sm font-extrabold text-slate-900">Recent XP Activity</h3>
                        <div id="xpHistoryContainer" class="mt-3 text-xs text-slate-400">Loading XP history...</div>
                    </div>
                </div>
            </section>
        </div>
    </div>
</div>
@endsection

@section('guardian-modals')
<div id="addChildModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
    <div class="w-full max-w-lg rounded-3xl bg-white p-6 shadow-2xl">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h2 class="text-lg font-extrabold text-slate-900">Add Diabetic Child Profile</h2>
            <button id="closeAddChildBtn" type="button" class="text-sm font-bold text-slate-400 hover:text-slate-700">✕</button>
        </div>

        <div id="addChildError" class="mt-4 hidden rounded-2xl border border-rose-200 bg-rose-50 p-3.5 text-xs font-bold text-rose-700">
            <p id="addChildErrorText"></p>
            <a id="modalUpgradeBtn" href="{{ route('guardian.plans') }}"
                class="mt-2.5 hidden inline-block rounded-xl bg-indigo-600 px-3.5 py-1.5 text-xs font-extrabold text-white hover:bg-indigo-700">
                View Subscription Plans →
            </a>
        </div>

        <form id="addChildForm" class="mt-4 space-y-3.5">
            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs font-bold text-slate-600">Child Name *</label>
                    <input name="name" type="text" required placeholder="e.g. Ahmad"
                        class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-bold text-slate-600">Date of Birth (6 – 12 yrs) *</label>
                    <input name="date_of_birth"
                        type="date"
                        required
                        min="{{ now()->subYears(12)->toDateString() }}"
                        max="{{ now()->subYears(6)->toDateString() }}"
                        class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500">
                </div>
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs font-bold text-slate-600">Gender *</label>
                    <select name="gender" required class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500">
                        <option value="male">Boy</option>
                        <option value="female">Girl</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-bold text-slate-600">Diabetes Type *</label>
                    <select name="diabetes_type" required class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500">
                        <option value="type1">Type 1 Diabetes</option>
                        <option value="type2">Type 2 Diabetes</option>
                    </select>
                </div>
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs font-bold text-slate-600">Relationship</label>
                    <select name="guardian_relationship" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500">
                        <option value="Father">Father</option>
                        <option value="Mother">Mother</option>
                        <option value="Guardian">Guardian</option>
                        <option value="Uncle">Uncle / Aunt</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-bold text-slate-600">Emergency Contact</label>
                    <input name="emergency_contact" type="tel" maxlength="30" placeholder="e.g. 0791234567"
                        class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500">
                </div>
            </div>

            <p class="rounded-2xl bg-slate-50 p-3 text-[11px] font-medium text-slate-500">
                Clinical targets, HbA1c, height, weight, and insulin plans are entered and managed by your child's subscribed doctor.
            </p>

            <div class="flex justify-end gap-2 pt-2">
                <button id="cancelAddChildBtn" type="button" class="rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-600">Cancel</button>
                <button id="saveChildBtn" type="submit" class="rounded-xl bg-indigo-600 px-5 py-2.5 text-xs font-extrabold text-white hover:bg-indigo-700">Create Child &amp; Code</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/guardian/verifications.js') }}"></script>
<script src="{{ asset('js/guardian/children.js') }}"></script>
@endpush