@extends('layouts.app')

@section('title', 'Guardian Dashboard — Tawazun')

@section('content')
<div id="guardianApp"
    data-kids-url="{{ env('KIDS_APP_URL', 'http://localhost:5173') }}"
    class="min-h-screen bg-slate-50 text-slate-900">

    <!-- Top Navigation -->
    <header class="sticky top-0 z-30 border-b border-slate-200/80 bg-white/90 backdrop-blur-md">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-3.5 sm:px-6">
            <div class="flex items-center gap-4">
                <a href="{{ route('landing') }}"><x-tawazun-logo size="sm" /></a>

                <!-- Main Section Switcher -->
                <nav class="flex items-center gap-1 rounded-xl bg-slate-100 p-1">
                    <button type="button" data-page="children"
                        class="page-nav-btn rounded-lg bg-white px-3.5 py-1.5 text-xs font-extrabold text-indigo-700 shadow-sm">
                        My Children
                    </button>
                    <button type="button" data-page="doctors"
                        class="page-nav-btn rounded-lg px-3.5 py-1.5 text-xs font-bold text-slate-600 hover:text-indigo-700">
                        Find Doctors
                    </button>
                    <button type="button" data-page="plans"
                        class="page-nav-btn rounded-lg px-3.5 py-1.5 text-xs font-bold text-slate-600 hover:text-indigo-700">
                        Subscriptions
                    </button>
                </nav>
            </div>

            <div class="flex items-center gap-2.5">
                <span id="guardianName" class="hidden text-sm font-bold text-slate-700 md:inline"></span>
                <a href="{{ env('KIDS_APP_URL', 'http://localhost:5173') }}" target="_blank"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-indigo-200 bg-indigo-50 px-3 py-2 text-xs font-extrabold text-indigo-700 transition hover:bg-indigo-100">
                    ★ Kids World
                </a>
                <button id="logoutBtn" type="button"
                    class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-600 transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-600">
                    Logout
                </button>
            </div>
        </div>
    </header>

    <!-- Floating Toast (Always above modals) -->
    <div id="toastBox" class="fixed right-5 top-20 z-[60] hidden max-w-sm rounded-2xl border px-4 py-3 text-sm font-bold shadow-lg"></div>

    <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6">

        <!-- ==================== PAGE 1: MY CHILDREN ==================== -->
        <div id="page-children" class="page-view space-y-6">
            <!-- Child Switcher + Add Child -->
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

            <!-- Active Child Workspace -->
            <section id="workspaceSection" class="hidden space-y-6">
                <!-- Hero Code & Quick Info Bar -->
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

                <!-- Child Sub-Tabs -->
                <div class="flex flex-wrap gap-2 border-b border-slate-200 pb-3">
                    <button data-tab="overview" class="tab-btn rounded-xl bg-indigo-600 px-4 py-2 text-xs font-extrabold text-white">Overview</button>
                    <button data-tab="logs" class="tab-btn rounded-xl bg-white px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-100">Health Logs</button>
                    <button data-tab="ai" class="tab-btn rounded-xl bg-white px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-100">AI Meal &amp; Summary</button>
                    <button data-tab="appointments" class="tab-btn rounded-xl bg-white px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-100">Appointments</button>
                </div>

                <!-- TAB 1: OVERVIEW -->
                <div id="tab-overview" class="tab-panel space-y-6">
                    <div id="overviewStats" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4"></div>

                    <!-- Deduct XP Card -->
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

                <!-- TAB 2: LOGS (Glucose, Meals, Insulin only) -->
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

                <!-- TAB 3: AI TOOLS -->
                <div id="tab-ai" class="tab-panel hidden grid gap-6 lg:grid-cols-2">
                    <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm">
                        <h3 class="text-base font-extrabold text-slate-900">AI Meal Analyzer</h3>
                        <p class="mt-1 text-xs text-slate-500">Type a meal or upload a photo to estimate carbs, sugar &amp; glycemic impact.</p>

                        <form id="aiMealForm" class="mt-4 space-y-3.5">
                            <div class="grid grid-cols-2 gap-3">
                                <select name="meal_type" required class="rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm font-medium outline-none focus:border-indigo-500">
                                    <option value="breakfast">Breakfast</option>
                                    <option value="lunch">Lunch</option>
                                    <option value="dinner">Dinner</option>
                                    <option value="snack">Snack</option>
                                </select>
                                <select name="language" class="rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm font-medium outline-none focus:border-indigo-500">
                                    <option value="ar">Arabic</option>
                                    <option value="en">English</option>
                                </select>
                            </div>

                            <textarea name="food_text" rows="2" placeholder="e.g. Grilled chicken sandwich with apple juice"
                                class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-medium outline-none focus:border-indigo-500"></textarea>

                            <input name="image" type="file" accept=".jpg,.jpeg,.png,.webp"
                                class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-3 file:py-1.5 file:font-bold file:text-indigo-700">

                            <button id="aiMealBtn" type="submit"
                                class="w-full rounded-xl bg-indigo-600 px-4 py-3 text-xs font-extrabold text-white transition hover:bg-indigo-700">
                                Analyze &amp; Save Meal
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

                <!-- TAB 4: APPOINTMENTS -->
                <div id="tab-appointments" class="tab-panel hidden space-y-4">
                    <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-base font-extrabold text-slate-900">Booked Appointments</h3>
                            <div class="flex gap-2">
                                <button type="button" onclick="switchPage('doctors')"
                                    class="rounded-xl bg-indigo-600 px-3.5 py-1.5 text-xs font-extrabold text-white hover:bg-indigo-700">
                                    + Book New Visit
                                </button>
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

        <!-- ==================== PAGE 2: FIND DOCTORS ==================== -->
        <div id="page-doctors" class="page-view hidden space-y-6">
            <div class="flex flex-col gap-4 rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-xl font-extrabold text-slate-900">Available Pediatric Specialists</h1>
                    <p class="mt-0.5 text-xs font-medium text-slate-500">Browse verified diabetes doctors and book an online or clinic consultation for your child.</p>
                </div>
                <input id="doctorSearch" type="text" placeholder="Search by name or specialty..."
                    class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-medium outline-none focus:border-indigo-500 sm:w-72">
            </div>

            <div id="doctorsGrid" class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                <div class="col-span-full rounded-3xl border border-dashed border-slate-200 bg-white p-8 text-center text-sm text-slate-400">
                    Loading available doctors...
                </div>
            </div>
        </div>

        <!-- ==================== PAGE 3: SUBSCRIPTIONS & PLANS ==================== -->
        <div id="page-plans" class="page-view hidden space-y-6">
            <div class="rounded-3xl bg-gradient-to-r from-indigo-600 to-violet-700 p-6 text-white shadow-lg shadow-indigo-200/60">
                <p class="text-xs font-bold uppercase tracking-wider text-indigo-200">Your Active Subscription</p>
                <div class="mt-2 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div>
                        <h1 id="currentPlanName" class="text-2xl font-extrabold">Free Family Plan</h1>
                        <p id="currentPlanDetails" class="mt-1 text-xs text-indigo-100">Loading usage &amp; limits...</p>
                    </div>
                    <span id="currentPlanBadge" class="inline-flex w-fit rounded-full bg-white/20 px-4 py-1.5 text-xs font-extrabold">Active</span>
                </div>
            </div>

            <div class="grid gap-6 md:grid-cols-2">
                <!-- Free Plan -->
                <div class="flex flex-col justify-between rounded-3xl border border-slate-200 bg-white p-7 shadow-sm">
                    <div>
                        <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-extrabold text-slate-600">Starter</span>
                        <h2 class="mt-4 text-2xl font-extrabold text-slate-900">Free Plan</h2>
                        <p class="mt-1 text-3xl font-extrabold text-indigo-600">0 <span class="text-sm font-semibold text-slate-400">JOD / month</span></p>
                        <ul class="mt-5 space-y-2.5 text-sm text-slate-600">
                            <li>✓ 1 Diabetic Child Profile + Hero World</li>
                            <li>✓ 3 AI Meal Analyses per day</li>
                            <li>✓ Unlimited Glucose &amp; Insulin Logging</li>
                            <li>✓ Doctor Directory &amp; Appointment Booking</li>
                            <li class="text-slate-400">✕ Weekly AI Pediatric Summary</li>
                        </ul>
                    </div>
                    <button type="button" disabled
                        class="mt-6 w-full rounded-2xl border border-slate-200 bg-slate-50 py-3 text-xs font-extrabold text-slate-400">
                        Included by Default
                    </button>
                </div>

                <!-- Family Care Plan -->
                <div class="flex flex-col justify-between rounded-3xl border-2 border-indigo-600 bg-white p-7 shadow-xl shadow-indigo-100">
                    <div>
                        <div class="flex items-center justify-between">
                            <span class="rounded-full bg-indigo-100 px-3 py-1 text-xs font-extrabold text-indigo-700">Recommended</span>
                            <span class="text-xs font-bold text-cyan-600">Most Popular</span>
                        </div>
                        <h2 class="mt-4 text-2xl font-extrabold text-slate-900">Family Care</h2>
                        <p class="mt-1 text-3xl font-extrabold text-indigo-600">5 <span class="text-sm font-semibold text-slate-400">JOD / month</span></p>
                        <ul class="mt-5 space-y-2.5 text-sm text-slate-700">
                            <li>✓ Up to <strong>5 Children</strong> under one Guardian account</li>
                            <li>✓ <strong>Unlimited</strong> AI Meal Vision &amp; Carb Estimates</li>
                            <li>✓ Full <strong>Weekly AI Trend Summary</strong></li>
                            <li>✓ Priority Doctor Booking &amp; CliQ Support</li>
                            <li>✓ All Kids RPG World &amp; AR Workout Features</li>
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

    </main>
</div>

<div id="addChildModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
    <div class="w-full max-w-lg rounded-3xl bg-white p-6 shadow-2xl">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h2 class="text-lg font-extrabold text-slate-900">Add Diabetic Child Profile</h2>
            <button id="closeAddChildBtn" type="button" class="text-sm font-bold text-slate-400 hover:text-slate-700">✕</button>
        </div>

        <div id="addChildError" class="mt-4 hidden rounded-2xl border border-rose-200 bg-rose-50 p-3.5 text-xs font-bold text-rose-700">
            <p id="addChildErrorText"></p>
            <button id="modalUpgradeBtn" type="button"
                class="mt-2.5 hidden rounded-xl bg-indigo-600 px-3.5 py-1.5 text-xs font-extrabold text-white hover:bg-indigo-700">
                View Subscription Plans →
            </button>
        </div>

        <form id="addChildForm" class="mt-4 space-y-3.5">
            <!-- Name & DOB (6 - 12 yrs) -->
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

            <!-- Gender & Diabetes Type -->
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

            <!-- Relationship & Emergency Contact -->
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

            <!-- Pediatric Diabetes Targets (Optional) -->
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

            <!-- Optional Growth Info (Height & Weight) -->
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

<!-- ==================== MODAL 2: BOOK APPOINTMENT ==================== -->
<div id="bookModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
    <div class="w-full max-w-lg rounded-3xl bg-white p-6 shadow-2xl">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h2 id="bookModalTitle" class="text-lg font-extrabold text-slate-900">Book Appointment</h2>
            <button id="closeBookModalBtn" type="button" class="text-sm font-bold text-slate-400 hover:text-slate-700">✕</button>
        </div>

        <div id="bookError" class="mt-4 hidden rounded-2xl border border-rose-200 bg-rose-50 p-3 text-xs font-bold text-rose-700"></div>

        <form id="bookForm" class="mt-4 space-y-3.5">
            <input type="hidden" name="doctor_id" id="bookDoctorId">

            <div>
                <label class="mb-1 block text-xs font-bold text-slate-600">Select Child</label>
                <select name="patient_id" id="bookPatientSelect" required
                    class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500"></select>
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs font-bold text-slate-600">Appointment Date</label>
                    <input id="bookDateInput" name="appointment_date" type="date" required
                        class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-bold text-slate-600">Available Time Slot</label>
                    <select id="bookSlotSelect" name="start_time" required
                        class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-indigo-500">
                        <option value="">Pick a date first</option>
                    </select>
                </div>
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs font-bold text-slate-600">Consultation Type</label>
                    <select name="consultation_type" required
                        class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-indigo-500">
                        <option value="online">Online</option>
                        <option value="clinic">In-Clinic</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-bold text-slate-600">Payment Method</label>
                    <select name="payment_method" required
                        class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-indigo-500">
                        <option value="cliq">CliQ</option>
                        <option value="cash">Cash</option>
                    </select>
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button id="cancelBookBtn" type="button" class="rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-600">Cancel</button>
                <button id="confirmBookBtn" type="submit" class="rounded-xl bg-indigo-600 px-5 py-2.5 text-xs font-extrabold text-white hover:bg-indigo-700">Confirm Booking</button>
            </div>
        </form>
    </div>
</div>

<script>
    const token = localStorage.getItem('tawazun_token');
    const role = localStorage.getItem('tawazun_role');
    const user = JSON.parse(localStorage.getItem('tawazun_user') || '{}');

    if (!token || role !== 'guardian') {
        window.location.href = '/login?role=guardian';
    }

    document.getElementById('guardianName').textContent = user.name || 'Guardian';

    let dependents = [];
    let activeChild = null;
    let activeLogType = 'glucose';
    let allDoctors = [];
    let currentQuota = {};

    const api = async (url, options = {}) => {
        const headers = {
            'Accept': 'application/json',
            'Authorization': `Bearer ${token}`,
            ...(options.headers || {})
        };
        if (!(options.body instanceof FormData)) {
            headers['Content-Type'] = 'application/json';
        }
        const res = await fetch(url, {
            ...options,
            headers
        });
        const data = await res.json().catch(() => ({}));
        if (res.status === 401) {
            localStorage.clear();
            window.location.href = '/login?role=guardian';
            return;
        }
        if (!res.ok) {
            const firstErr = data.errors ? Object.values(data.errors)[0]?.[0] : null;
            const err = new Error(firstErr || data.message || 'Request failed');
            err.data = data;
            err.status = res.status;
            throw err;
        }
        return data;
    };


    const Toast = Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 3500,
        timerProgressBar: true,
    });

    const showToast = (msg, isError = false) => {
        Toast.fire({
            icon: isError ? 'error' : 'success',
            title: msg,
        });
    };

    // ==================== PAGE NAVIGATION ====================
    window.switchPage = (pageName) => {
        document.querySelectorAll('.page-view').forEach(p => p.classList.add('hidden'));
        document.getElementById('page-' + pageName).classList.remove('hidden');

        document.querySelectorAll('.page-nav-btn').forEach(b => {
            const active = b.dataset.page === pageName;
            b.className = active ?
                'page-nav-btn rounded-lg bg-white px-3.5 py-1.5 text-xs font-extrabold text-indigo-700 shadow-sm' :
                'page-nav-btn rounded-lg px-3.5 py-1.5 text-xs font-bold text-slate-600 hover:text-indigo-700';
        });

        if (pageName === 'doctors' && !allDoctors.length) {
            loadDoctors();
        }
        if (pageName === 'plans') {
            loadSubscriptionStatus();
        }
    };

    document.querySelectorAll('.page-nav-btn').forEach(btn => {
        btn.addEventListener('click', () => switchPage(btn.dataset.page));
    });

    // ==================== SUBSCRIPTION STATUS & CANCEL ====================
    const loadSubscriptionStatus = async () => {
        const upgradeBtn = document.getElementById('upgradePlanBtn');
        const cancelBtn = document.getElementById('cancelPlanBtn');
        const badge = document.getElementById('currentPlanBadge');

        try {
            const data = await api('/api/subscriptions/current');
            const active = data.active_subscription;
            const isPaidActive = active && Number(active.plan?.price || 0) > 0;

            if (isPaidActive) {
                upgradeBtn.disabled = true;
                upgradeBtn.className = 'mt-6 w-full rounded-2xl border border-emerald-200 bg-emerald-50 py-3.5 text-xs font-extrabold text-emerald-700 cursor-not-allowed';

                if (active.status === 'cancelled') {
                    upgradeBtn.textContent = `Cancelled — Active until ${active.to_date}`;
                    badge.textContent = `Ends ${active.to_date} (No Renewal)`;
                    cancelBtn.classList.add('hidden');
                } else {
                    upgradeBtn.textContent = `Current Active Plan (Until ${active.to_date})`;
                    badge.textContent = `Active until ${active.to_date}`;
                    cancelBtn.classList.remove('hidden');
                }
            } else {
                upgradeBtn.disabled = false;
                upgradeBtn.textContent = 'Upgrade to Family Care';
                upgradeBtn.className = 'mt-6 w-full rounded-2xl bg-indigo-600 py-3.5 text-xs font-extrabold text-white shadow-md shadow-indigo-200 transition hover:bg-indigo-700';
                badge.textContent = 'Free Tier';
                cancelBtn.classList.add('hidden');
            }
        } catch (err) {
            console.error('Subscription status error:', err);
        }
    };

    document.getElementById('cancelPlanBtn').onclick = async () => {
        const result = await Swal.fire({
            title: 'Cancel Subscription?',
            text: 'You will keep Family Care features until the end of your current month without auto-renewal.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#e11d48',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Yes, cancel it',
            cancelButtonText: 'Keep plan',
        });

        if (!result.isConfirmed) return;

        const btn = document.getElementById('cancelPlanBtn');
        btn.disabled = true;
        try {
            const res = await api('/api/subscriptions/cancel', {
                method: 'POST'
            });
            showToast(res.message || 'Subscription cancelled.');
            await loadSubscriptionStatus();
            await loadDependents();
        } catch (err) {
            showToast(err.message, true);
        } finally {
            btn.disabled = false;
        }
    };

    // ==================== DEPENDENTS ====================
    const loadDependents = async () => {
        try {
            const data = await api('/api/guardian/dependents');
            dependents = data.dependents || [];
            currentQuota = data.quota || {};

            const maxC = currentQuota.max_children ?? 1;
            const planLabel = currentQuota.plan_name || 'Free Plan';
            document.getElementById('quotaText').textContent =
                `Plan: ${planLabel} · Children: ${dependents.length} / ${maxC}`;
            document.getElementById('currentPlanName').textContent = planLabel;
            document.getElementById('currentPlanDetails').textContent =
                `Using ${dependents.length} of ${maxC} child slots · Daily AI Meal limit: ${currentQuota.max_daily_ai_meals ?? 3}/day`;

            renderChildren();
            if (dependents.length > 0) {
                const keep = activeChild && dependents.find(c => c.id === activeChild.id);
                selectChild(keep || dependents[0]);
            } else {
                document.getElementById('workspaceSection').classList.add('hidden');
            }

            await loadSubscriptionStatus();
        } catch (err) {
            showToast(err.message, true);
        }
    };

    const renderChildren = () => {
        const list = document.getElementById('childrenList');
        if (!dependents.length) {
            list.innerHTML = `<div class="col-span-full rounded-2xl border border-dashed border-slate-300 p-6 text-center text-sm text-slate-500">
                No children added yet. Click <strong>+ Add Child</strong> to create your child's profile and Hero Login Code.
            </div>`;
            return;
        }

        list.innerHTML = dependents.map(c => {
            const isSelected = activeChild && activeChild.id === c.id;
            const xp = c.gamification?.total_xp ?? 0;
            const lvl = c.gamification?.current_level ?? 1;
            return `
                <button type="button" onclick="selectChildById(${c.id})"
                        class="flex items-center justify-between rounded-2xl border p-4 text-left transition ${
                            isSelected ? 'border-indigo-500 bg-indigo-50/70 ring-2 ring-indigo-200' : 'border-slate-200 bg-white hover:border-indigo-300'
                        }">
                    <div>
                        <p class="font-extrabold text-slate-900">${c.user?.name || 'Child'}</p>
                        <p class="mt-0.5 font-mono text-xs font-bold text-indigo-600">${c.login_code}</p>
                    </div>
                    <div class="text-right">
                        <span class="rounded-lg bg-amber-100 px-2 py-0.5 text-[11px] font-extrabold text-amber-800">Lvl ${lvl}</span>
                        <p class="mt-1 text-[11px] font-bold text-slate-500">${xp} XP</p>
                    </div>
                </button>`;
        }).join('');
    };

    window.selectChildById = (id) => {
        const found = dependents.find(c => c.id === id);
        if (found) selectChild(found);
    };

    const selectChild = (child) => {
        activeChild = child;
        renderChildren();
        document.getElementById('workspaceSection').classList.remove('hidden');
        document.getElementById('activeChildName').textContent = child.user?.name || 'Hero';
        document.getElementById('activeChildType').textContent = child.diabetes_type || 'diabetes';
        document.getElementById('activeHeroCode').textContent = child.login_code;
        document.getElementById('activeChildMeta').textContent =
            `HbA1c: ${child.hba1c_latest ?? '—'}% · Level ${child.gamification?.current_level ?? 1}`;

        loadOverview();
        loadLogs(activeLogType);
        loadAppointments();
    };

    const loadOverview = async () => {
        if (!activeChild) return;
        try {
            const data = await api(`/api/guardian/dependents/${activeChild.id}/overview`);
            const s = data.summary || data.stats || data;
            document.getElementById('overviewStats').innerHTML = `
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <p class="text-xs font-bold text-slate-500">Latest / Avg Glucose</p>
                    <p class="mt-1 text-2xl font-extrabold text-indigo-600">${s.latest_glucose?.reading_value ?? s.glucose_avg ?? '—'} <span class="text-xs text-slate-400">mg/dL</span></p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <p class="text-xs font-bold text-slate-500">Total XP &amp; Level</p>
                    <p class="mt-1 text-2xl font-extrabold text-amber-600">${activeChild.gamification?.total_xp ?? 0} <span class="text-xs text-slate-400">XP</span></p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <p class="text-xs font-bold text-slate-500">Meals Logged</p>
                    <p class="mt-1 text-2xl font-extrabold text-slate-900">${s.meals_count ?? s.today_meals ?? 0}</p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <p class="text-xs font-bold text-slate-500">Insulin Doses</p>
                    <p class="mt-1 text-2xl font-extrabold text-cyan-600">${s.insulin_count ?? s.today_insulin ?? 0}</p>
                </div>`;
        } catch (err) {
            document.getElementById('overviewStats').innerHTML = `<p class="col-span-full text-xs text-rose-500">${err.message}</p>`;
        }
    };

    const loadLogs = async (type) => {
        if (!activeChild) return;
        activeLogType = type;
        const container = document.getElementById('logsContainer');
        container.innerHTML = '<p class="text-xs text-slate-400">Loading logs...</p>';
        try {
            const data = await api(`/api/guardian/dependents/${activeChild.id}/logs?type=${type}`);
            const rows = data.logs || data[type] || data.data || [];
            if (!Array.isArray(rows) || !rows.length) {
                container.innerHTML = `<p class="text-sm text-slate-400">No ${type} logs recorded yet.</p>`;
                return;
            }
            container.innerHTML = `<div class="divide-y divide-slate-100">${rows.slice(0, 15).map(r => `
                <div class="flex items-center justify-between py-3 text-sm">
                    <div>
                        <p class="font-bold text-slate-800">${r.food_name || (r.reading_value ? r.reading_value + ' mg/dL' : null) || (r.units ? r.units + ' units' : 'Entry')}</p>
                        <p class="text-xs text-slate-400">${r.logged_date || ''} ${r.logged_time || ''}</p>
                    </div>
                    <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-600">${r.meal_type || r.reading_type || r.insulin_type || type}</span>
                </div>`).join('')}</div>`;
        } catch (err) {
            container.innerHTML = `<p class="text-xs text-rose-500">${err.message}</p>`;
        }
    };

    const loadAppointments = async () => {
        const list = document.getElementById('appointmentsList');
        try {
            const data = await api('/api/appointments');
            const items = data.appointments || data.data || [];
            if (!items.length) {
                list.innerHTML = '<p class="text-sm text-slate-400">No appointments booked yet.</p>';
                return;
            }
            list.innerHTML = items.map(a => `
                <div class="flex items-center justify-between rounded-2xl border border-slate-100 bg-slate-50 p-4">
                    <div>
                        <p class="font-bold text-slate-900">Dr. ${a.doctor?.user?.name || 'Specialist'}</p>
                        <p class="text-xs text-slate-500">${a.appointment_date || ''} · ${a.start_time || ''} · ${a.consultation_type || ''}</p>
                    </div>
                    <span class="rounded-full bg-indigo-100 px-3 py-1 text-xs font-extrabold text-indigo-700">${a.status}</span>
                </div>`).join('');
        } catch (err) {
            list.innerHTML = `<p class="text-xs text-rose-500">${err.message}</p>`;
        }
    };

    const loadDoctors = async () => {
        const grid = document.getElementById('doctorsGrid');
        try {
            const data = await api('/api/doctors');
            allDoctors = data.doctors || data.data || [];
            renderDoctors(allDoctors);
        } catch (err) {
            grid.innerHTML = `<div class="col-span-full rounded-2xl bg-rose-50 p-4 text-xs font-bold text-rose-600">${err.message}</div>`;
        }
    };

    const renderDoctors = (list) => {
        const grid = document.getElementById('doctorsGrid');
        if (!list.length) {
            grid.innerHTML = `<div class="col-span-full rounded-3xl border border-dashed border-slate-200 bg-white p-8 text-center text-sm text-slate-400">No approved doctors available yet.</div>`;
            return;
        }
        grid.innerHTML = list.map(d => `
            <div class="flex flex-col justify-between rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm transition hover:shadow-md">
                <div>
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h3 class="text-base font-extrabold text-slate-900">Dr. ${d.user?.name || 'Specialist'}</h3>
                            <p class="text-xs font-bold text-indigo-600">${d.specialization || 'Pediatric Diabetes'}</p>
                        </div>
                        <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-[11px] font-bold text-slate-600">${d.experience_years ?? 0} yrs</span>
                    </div>
                    <p class="mt-3 line-clamp-2 text-xs text-slate-500">${d.bio || 'Specialized in pediatric diabetes management and care plans.'}</p>
                    <div class="mt-4 flex flex-wrap gap-2 text-[11px] font-bold text-slate-600">
                        <span class="rounded-lg bg-indigo-50 px-2.5 py-1 text-indigo-700">Online: ${d.online_fee ?? 0} JOD</span>
                        <span class="rounded-lg bg-cyan-50 px-2.5 py-1 text-cyan-700">Clinic: ${d.clinic_fee ?? 0} JOD</span>
                    </div>
                </div>
                <button type="button" onclick="openBookModal(${d.id}, '${(d.user?.name || 'Specialist').replace(/'/g, "\\'")}')"
                        class="mt-5 w-full rounded-xl bg-indigo-600 py-2.5 text-xs font-extrabold text-white transition hover:bg-indigo-700">
                    Book Appointment
                </button>
            </div>`).join('');
    };

    document.getElementById('doctorSearch').addEventListener('input', (e) => {
        const q = e.target.value.toLowerCase();
        renderDoctors(allDoctors.filter(d =>
            (d.user?.name || '').toLowerCase().includes(q) ||
            (d.specialization || '').toLowerCase().includes(q)
        ));
    });

    const bookModal = document.getElementById('bookModal');
    const toggleBookModal = (show) => {
        bookModal.classList.toggle('hidden', !show);
        bookModal.classList.toggle('flex', show);
    };

    window.openBookModal = (doctorId, doctorName) => {
        if (!dependents.length) {
            showToast('Please add a child profile first before booking an appointment.', true);
            switchPage('children');
            return;
        }
        document.getElementById('bookDoctorId').value = doctorId;
        document.getElementById('bookModalTitle').textContent = `Book with Dr. ${doctorName}`;
        document.getElementById('bookError').classList.add('hidden');
        document.getElementById('bookPatientSelect').innerHTML = dependents.map(c =>
            `<option value="${c.id}">${c.user?.name || 'Child'}</option>`
        ).join('');
        document.getElementById('bookDateInput').value = '';
        document.getElementById('bookSlotSelect').innerHTML = '<option value="">Pick a date first</option>';
        toggleBookModal(true);
    };

    document.getElementById('closeBookModalBtn').onclick = () => toggleBookModal(false);
    document.getElementById('cancelBookBtn').onclick = () => toggleBookModal(false);

    document.getElementById('bookDateInput').addEventListener('change', async (e) => {
        const doctorId = document.getElementById('bookDoctorId').value;
        const date = e.target.value;
        const slotSelect = document.getElementById('bookSlotSelect');
        if (!date) return;
        slotSelect.innerHTML = '<option value="">Loading slots...</option>';
        try {
            const data = await api(`/api/doctors/${doctorId}/available-slots?date=${date}`);
            const slots = data.available_slots || data.slots || [];
            if (!slots.length) {
                slotSelect.innerHTML = '<option value="">No slots available on this date</option>';
                return;
            }
            slotSelect.innerHTML = slots.map(s => {
                const val = typeof s === 'string' ? s : (s.start_time || s.time);
                return `<option value="${val}">${val}</option>`;
            }).join('');
        } catch (err) {
            slotSelect.innerHTML = '<option value="">Failed to load slots</option>';
        }
    });

    document.getElementById('bookForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const errBox = document.getElementById('bookError');
        const btn = document.getElementById('confirmBookBtn');
        errBox.classList.add('hidden');
        btn.disabled = true;
        try {
            const payload = Object.fromEntries(new FormData(e.target).entries());
            await api('/api/appointments', {
                method: 'POST',
                body: JSON.stringify(payload)
            });
            toggleBookModal(false);
            showToast('Appointment booked successfully!');
            loadAppointments();
        } catch (err) {
            errBox.textContent = err.message;
            errBox.classList.remove('hidden');
        } finally {
            btn.disabled = false;
        }
    });

    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.tab-btn').forEach(b => {
                b.className = 'tab-btn rounded-xl bg-white px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-100';
            });
            btn.className = 'tab-btn rounded-xl bg-indigo-600 px-4 py-2 text-xs font-extrabold text-white';
            document.querySelectorAll('.tab-panel').forEach(p => p.classList.add('hidden'));
            document.getElementById('tab-' + btn.dataset.tab).classList.remove('hidden');
        });
    });

    document.querySelectorAll('.log-filter').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.log-filter').forEach(b => {
                b.className = 'log-filter rounded-xl border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-bold text-slate-600';
            });
            btn.className = 'log-filter rounded-xl bg-indigo-600 px-3.5 py-1.5 text-xs font-bold text-white';
            loadLogs(btn.dataset.logtype);
        });
    });

    const modal = document.getElementById('addChildModal');
    const addChildError = document.getElementById('addChildError');
    const addChildErrorText = document.getElementById('addChildErrorText');
    const modalUpgradeBtn = document.getElementById('modalUpgradeBtn');

    const toggleModal = (show) => {
        if (show) {
            addChildError.classList.add('hidden');
            modalUpgradeBtn.classList.add('hidden');
        }
        modal.classList.toggle('hidden', !show);
        modal.classList.toggle('flex', show);
    };
    document.getElementById('openAddChildBtn').onclick = () => toggleModal(true);
    document.getElementById('closeAddChildBtn').onclick = () => toggleModal(false);
    document.getElementById('cancelAddChildBtn').onclick = () => toggleModal(false);
    modalUpgradeBtn.onclick = () => {
        toggleModal(false);
        switchPage('plans');
    };

    document.getElementById('addChildForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const btn = document.getElementById('saveChildBtn');
        addChildError.classList.add('hidden');
        modalUpgradeBtn.classList.add('hidden');
        btn.disabled = true;
        try {
            const payload = Object.fromEntries(new FormData(e.target).entries());
            payload.ui_mode = 'kids';
            payload.health_condition = 'diabetes';
            Object.keys(payload).forEach(k => {
                if (payload[k] === '') delete payload[k];
            });
            const res = await api('/api/guardian/dependents', {
                method: 'POST',
                body: JSON.stringify(payload)
            });
            e.target.reset();
            toggleModal(false);
            showToast(`Child created! Hero Code: ${res.dependent?.login_code}`);
            await loadDependents();
        } catch (err) {
            addChildErrorText.textContent = err.message;
            addChildError.classList.remove('hidden');
            if (err.data?.upgrade_required || err.status === 403) {
                modalUpgradeBtn.classList.remove('hidden');
            }
        } finally {
            btn.disabled = false;
        }
    });

    document.getElementById('copyCodeBtn').onclick = () => {
        if (!activeChild) return;
        navigator.clipboard.writeText(activeChild.login_code);
        showToast('Hero Login Code copied!');
    };


    document.getElementById('regenCodeBtn').onclick = async () => {
        if (!activeChild) return;

        const result = await Swal.fire({
            title: 'Regenerate Hero Code?',
            text: 'This will sign out the child’s current device immediately.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#4f46e5',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Yes, regenerate',
            cancelButtonText: 'Cancel',
        });

        if (!result.isConfirmed) return;

        try {
            const res = await api(`/api/guardian/dependents/${activeChild.id}/regenerate-code`, {
                method: 'POST',
            });
            await Swal.fire({
                title: 'New Hero Code Ready!',
                html: `<p class="text-sm text-slate-600 mb-2">Share this new code with your hero:</p>
                       <div class="font-mono text-2xl font-extrabold tracking-widest text-indigo-600 bg-indigo-50 py-2.5 rounded-xl">${res.login_code}</div>`,
                icon: 'success',
                confirmButtonColor: '#4f46e5',
            });
            await loadDependents();
        } catch (err) {
            showToast(err.message, true);
        }
    };

    document.getElementById('aiMealForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!activeChild) return;
        const btn = document.getElementById('aiMealBtn');
        const box = document.getElementById('aiMealResult');
        btn.disabled = true;
        btn.textContent = 'Analyzing...';
        try {
            const fd = new FormData(e.target);
            fd.append('patient_id', activeChild.id);
            const res = await api('/api/ai/analyze-meal', {
                method: 'POST',
                body: fd
            });
            const a = res.analysis || {};
            box.innerHTML = `<p class="font-extrabold text-indigo-700">${a.food_name || 'Analyzed Meal'}</p>
                <p class="mt-1">Calories: <strong>${a.calories ?? 0}</strong> · Carbs: <strong>${a.carbs_grams ?? 0}g</strong> · Sugar: <strong>${a.sugar_grams ?? 0}g</strong></p>
                <p class="mt-2">${a.ai_advice || ''}</p>`;
            box.classList.remove('hidden');
            showToast('Meal analyzed and logged!');
            loadOverview();
        } catch (err) {
            showToast(err.message, true);
        } finally {
            btn.disabled = false;
            btn.textContent = 'Analyze & Save Meal';
        }
    });

    document.getElementById('weeklySummaryBtn').onclick = async () => {
        if (!activeChild) return;
        const box = document.getElementById('weeklySummaryResult');
        box.textContent = 'Generating AI weekly summary...';
        try {
            const res = await api(`/api/ai/guardian/dependents/${activeChild.id}/weekly-summary`);
            box.textContent = typeof res.summary === 'string' ? res.summary : JSON.stringify(res.summary || res, null, 2);
        } catch (err) {
            box.textContent = err.message;
        }
    };

    document.getElementById('upgradePlanBtn').onclick = async () => {
        const btn = document.getElementById('upgradePlanBtn');
        btn.disabled = true;
        btn.textContent = 'Redirecting to Stripe...';
        try {
            const res = await api('/api/subscriptions/stripe/checkout', {
                method: 'POST',
                body: JSON.stringify({}),
            });
            window.location.href = res.checkout_url;
        } catch (err) {
            showToast(err.message, true);
            btn.disabled = false;
            btn.textContent = 'Upgrade to Family Care';
        }
    };

    document.getElementById('refreshAppointmentsBtn').onclick = loadAppointments;

    document.getElementById('logoutBtn').onclick = async () => {
        try {
            await api('/api/auth/logout', {
                method: 'POST'
            });
        } catch {}
        localStorage.clear();
        window.location.href = '/portal';
    };

    const urlParams = new URLSearchParams(window.location.search);
    const stripeSessionId = urlParams.get('stripe_session_id');
    if (stripeSessionId) {
        switchPage('plans');
        api('/api/subscriptions/stripe/verify', {
            method: 'POST',
            body: JSON.stringify({
                session_id: stripeSessionId
            }),
        }).then(async res => {
            showToast(res.message || 'Family Care plan activated!');
            window.history.replaceState({}, '', '/guardian/dashboard');
            await loadDependents();
        }).catch(async err => {
            showToast(err.message, true);
            window.history.replaceState({}, '', '/guardian/dashboard');
            await loadDependents();
        });
    } else if (urlParams.get('stripe_canceled')) {
        switchPage('plans');
        showToast('Stripe checkout was canceled.', true);
        window.history.replaceState({}, '', '/guardian/dashboard');
        loadDependents();
    } else {
        loadDependents();
    }
</script>
@endsection