@extends('guardian.layouts.app')

@section('title', 'My Children — Tawazun')

@section('guardian-content')
<div class="space-y-6">
    <section class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl font-extrabold text-slate-900">My Young Heroes</h1>
                <p id="quotaText" class="mt-0.5 text-xs font-semibold text-slate-500">Loading your family plan...</p>
            </div>
            <button id="openAddChildBtn" type="button"
                class="inline-flex items-center justify-center gap-2 rounded-2xl bg-indigo-600 px-5 py-2.5 text-sm font-extrabold text-white shadow-sm shadow-indigo-200 transition hover:bg-indigo-700">
                + Add Child
            </button>
        </div>

        <div id="childrenList" class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <div class="rounded-2xl border border-dashed border-slate-200 p-4 text-sm text-slate-400">
                Loading children...
            </div>
        </div>
    </section>

    <section id="verificationsSection" class="rounded-3xl border border-amber-200/80 bg-white p-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="text-base font-extrabold text-slate-900">Pending Child Verifications</h2>
                    <span id="pendingVerificationsBadge"
                        class="hidden rounded-full bg-amber-500 px-2.5 py-0.5 text-[11px] font-extrabold text-white">0</span>
                </div>
                <p class="mt-0.5 text-xs font-medium text-slate-500">
                    Confirm accurate readings to award XP, or reject inaccurate entries silently without alerting your child.
                </p>
            </div>

            <button id="refreshVerificationsBtn" type="button"
                class="rounded-xl border border-slate-200 px-3 py-1.5 text-xs font-bold text-slate-600 hover:bg-slate-50">
                Refresh
            </button>
        </div>

        <div id="pendingVerificationsList" class="mt-4 space-y-2.5">
            <p class="rounded-2xl bg-slate-50 py-4 text-center text-xs font-semibold text-slate-400">
                Checking pending logs...
            </p>
        </div>
    </section>

    <section id="workspaceSection" class="hidden space-y-6">
        <div class="flex flex-col justify-between gap-4 rounded-3xl bg-gradient-to-r from-indigo-600 via-indigo-700 to-cyan-600 p-6 text-white shadow-lg shadow-indigo-200/60 md:flex-row md:items-center">
            <div>
                <div class="flex items-center gap-2">
                    <span id="activeChildName" class="text-2xl font-extrabold"></span>
                    <span id="activeChildType" class="rounded-full bg-white/20 px-2.5 py-0.5 text-xs font-bold uppercase"></span>
                </div>
                <p id="activeChildMeta" class="mt-1 text-xs font-medium text-indigo-100"></p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <div class="rounded-2xl bg-white/15 px-4 py-2 backdrop-blur-sm">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-indigo-100">Hero Login Code</p>
                    <p id="activeHeroCode" class="font-mono text-lg font-extrabold tracking-widest"></p>
                </div>
                <button id="copyCodeBtn" type="button"
                    class="rounded-xl bg-white px-3.5 py-2.5 text-xs font-extrabold text-indigo-700 transition hover:bg-indigo-50">
                    Copy
                </button>
                <button id="regenCodeBtn" type="button"
                    class="rounded-xl border border-white/30 bg-white/10 px-3.5 py-2.5 text-xs font-bold text-white transition hover:bg-white/20">
                    Regenerate
                </button>
            </div>
        </div>

        <div class="flex flex-wrap gap-2 border-b border-slate-200 pb-3">
            <button data-tab="overview" class="tab-btn rounded-xl bg-indigo-600 px-4 py-2 text-xs font-extrabold text-white">Overview</button>
            <button data-tab="logs" class="tab-btn rounded-xl bg-white px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-100">Health Logs</button>
            <button data-tab="ai" class="tab-btn rounded-xl bg-white px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-100">AI Meal &amp; Summary</button>
            <button data-tab="appointments" class="tab-btn rounded-xl bg-white px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-100">Appointments</button>
        </div>

        <div id="tab-overview" class="tab-panel space-y-6">
            <div id="overviewStats" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4"></div>

            <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm">
                <h3 class="text-base font-extrabold text-slate-900">Behavior &amp; XP Coaching</h3>
                <p class="mt-1 text-xs text-slate-500">Deduct XP if your child skipped a logged check or had an unapproved snack.</p>
                <form id="deductXpForm" class="mt-4 flex flex-col gap-3 sm:flex-row">
                    <input name="points" type="number" min="5" max="200" required placeholder="XP (e.g. 15)"
                        class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-medium outline-none focus:border-indigo-500 sm:w-36">
                    <input name="reason" type="text" required placeholder="Reason (e.g. Skipped pre-lunch check)"
                        class="flex-1 rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-medium outline-none focus:border-indigo-500">
                    <button type="submit"
                        class="rounded-xl bg-rose-600 px-5 py-2.5 text-xs font-extrabold text-white transition hover:bg-rose-700">
                        Deduct XP
                    </button>
                </form>
            </div>
        </div>

        <div id="tab-logs" class="tab-panel hidden space-y-4">
            <div class="flex flex-wrap gap-2">
                <button data-logtype="glucose" class="log-filter rounded-xl bg-indigo-600 px-3.5 py-1.5 text-xs font-bold text-white">Glucose</button>
                <button data-logtype="meals" class="log-filter rounded-xl border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-bold text-slate-600">Meals</button>
                <button data-logtype="insulin" class="log-filter rounded-xl border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-bold text-slate-600">Insulin</button>
            </div>
            <div id="logsContainer" class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm">
                <p class="text-sm text-slate-400">Select a log type to view records.</p>
            </div>
        </div>


        <div id="tab-ai" class="tab-panel hidden space-y-6">
            <div class="rounded-3xl border border-indigo-200/80 bg-white p-6 shadow-sm">
                <div class="flex flex-col justify-between gap-4 border-b border-slate-100 pb-4 md:flex-row md:items-center">
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="text-base font-extrabold text-slate-900">End-of-Day AI Report &amp; Smart Alerts</h3>
                            <span class="rounded-full bg-indigo-100 px-2.5 py-0.5 text-[10px] font-extrabold text-indigo-700">Family Care</span>
                        </div>
                        <p class="mt-1 text-xs text-slate-500">Review everything your child did today across glucose checks, meals, insulin doses, and safety alerts.</p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <input id="dailySummaryDate" type="date"
                            value="{{ now()->toDateString() }}"
                            max="{{ now()->toDateString() }}"
                            class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-700 outline-none focus:border-indigo-500">
                        <button id="dailySummaryBtn" type="button"
                            class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-extrabold text-white shadow-sm transition hover:bg-indigo-700 disabled:opacity-60">
                            Generate End-of-Day Report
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
                    Pick a date and click <strong>Generate End-of-Day Report</strong> to get today's AI summary and smart parent alerts.
                </div>
            </div>

            <div class="grid gap-6 lg:grid-cols-2">
                <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm">
                    <h3 class="text-base font-extrabold text-slate-900">AI Meal Analyzer</h3>
                    <p class="mt-1 text-xs text-slate-500">Check a meal first, then confirm to log it for your child.</p>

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
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-extrabold text-slate-900">Weekly AI Summary</h3>
                            <p class="mt-1 text-xs text-slate-500">Get a 7-day pediatric trend digest for your child.</p>
                        </div>
                        <button id="weeklySummaryBtn" type="button"
                            class="rounded-xl bg-cyan-600 px-4 py-2 text-xs font-extrabold text-white transition hover:bg-cyan-700">
                            Generate
                        </button>
                    </div>
                    <div id="weeklySummaryResult" class="mt-4 rounded-2xl bg-slate-50 p-4 text-xs leading-relaxed text-slate-600">
                        Click "Generate" to analyze the past 7 days of readings and meals.
                    </div>
                </div>
            </div>
        </div>

        <div id="tab-appointments" class="tab-panel hidden space-y-4">
            <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-base font-extrabold text-slate-900">Booked Appointments</h3>
                    <div class="flex gap-2">
                        <a href="{{ route('guardian.doctors') }}"
                            class="rounded-xl bg-indigo-600 px-3.5 py-1.5 text-xs font-extrabold text-white hover:bg-indigo-700">
                            + Book New Visit
                        </a>
                        <button id="refreshAppointmentsBtn" type="button"
                            class="rounded-xl border border-slate-200 px-3 py-1.5 text-xs font-bold text-slate-600 hover:bg-slate-50">
                            Refresh
                        </button>
                    </div>
                </div>
                <div id="appointmentsList" class="mt-4 space-y-3 text-sm text-slate-500">
                    Loading appointments...
                </div>
            </div>
        </div>
    </section>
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
                    <select name="gender" required class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-indigo-500">
                        <option value="male">Boy</option>
                        <option value="female">Girl</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-bold text-slate-600">Diabetes Type *</label>
                    <select name="diabetes_type" required class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-indigo-500">
                        <option value="type1">Type 1 Diabetes</option>
                        <option value="type2">Type 2 Diabetes</option>
                    </select>
                </div>
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs font-bold text-slate-600">Relationship</label>
                    <select name="guardian_relationship" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-indigo-500">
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

            <div class="grid gap-3 sm:grid-cols-3">
                <div>
                    <label class="mb-1 block text-xs font-bold text-slate-600">Latest HbA1c (%)</label>
                    <input name="hba1c_latest" type="number" step="0.1" min="3" max="20" placeholder="7.2"
                        class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-bold text-slate-600">Target Glucose</label>
                    <input name="target_glucose" type="number" min="70" max="200" value="110" placeholder="110"
                        class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-bold text-slate-600">Daily Carbs (g)</label>
                    <input name="daily_carb_goal" type="number" min="30" max="400" placeholder="150"
                        class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500">
                </div>
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs font-bold text-slate-600">Height (cm) — Optional</label>
                    <input name="height_cm" type="number" step="0.1" min="80" max="180" placeholder="e.g. 130"
                        class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-bold text-slate-600">Current Weight (kg) — Optional</label>
                    <input name="current_weight" type="number" step="0.1" min="12" max="90" placeholder="e.g. 28"
                        class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500">
                </div>
            </div>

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