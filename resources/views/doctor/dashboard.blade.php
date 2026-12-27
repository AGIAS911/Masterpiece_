@extends('layouts.app')

@section('title', 'Doctor Dashboard — Tawazun')

@section('content')
<div id="doctorApp" class="min-h-screen bg-slate-50 text-slate-900">

    <!-- Top Navigation -->
    <header class="sticky top-0 z-30 border-b border-slate-200/80 bg-white/90 backdrop-blur-md">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-3.5 sm:px-6">
            <div class="flex items-center gap-4">
                <a href="{{ route('landing') }}"><x-tawazun-logo size="sm" /></a>

                <!-- Main Section Switcher -->
                <nav class="flex flex-wrap items-center gap-1 rounded-xl bg-slate-100 p-1">
                    <button type="button" data-page="patients"
                            class="page-nav-btn rounded-lg bg-white px-3.5 py-1.5 text-xs font-extrabold text-indigo-700 shadow-sm">
                        My Patients
                    </button>
                    <button type="button" data-page="appointments"
                            class="page-nav-btn rounded-lg px-3.5 py-1.5 text-xs font-bold text-slate-600 hover:text-indigo-700">
                        Appointments
                    </button>
                    <button type="button" data-page="schedule"
                            class="page-nav-btn rounded-lg px-3.5 py-1.5 text-xs font-bold text-slate-600 hover:text-indigo-700">
                        Schedule
                    </button>
                    <button type="button" data-page="profile"
                            class="page-nav-btn rounded-lg px-3.5 py-1.5 text-xs font-bold text-slate-600 hover:text-indigo-700">
                        Profile &amp; Plan
                    </button>
                </nav>
            </div>

            <div class="flex items-center gap-2.5">
                <span id="doctorStatusBadge" class="hidden rounded-full px-2.5 py-1 text-[11px] font-extrabold uppercase"></span>
                <span id="doctorName" class="hidden text-sm font-bold text-slate-700 md:inline"></span>
                <button id="logoutBtn" type="button"
                        class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-600 transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-600">
                    Logout
                </button>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6 space-y-6">

        <!-- Pending Approval Alert -->
        <div id="pendingBanner" class="hidden rounded-3xl border border-amber-200 bg-amber-50 p-4 text-xs font-bold text-amber-800">
            ⏳ Your medical license is currently under Admin review. You can update your profile now; patients, appointments, and weekly schedule unlock automatically once approved.
        </div>

        <!-- ==================== PAGE 1: MY PATIENTS ==================== -->
        <div id="page-patients" class="page-view space-y-6">

            <!-- KPIs Row -->
            <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm">
                    <p class="text-xs font-bold text-slate-500">Active Pediatric Patients</p>
                    <p id="kpiPatients" class="mt-1 text-2xl font-extrabold text-indigo-600">—</p>
                </div>
                <div class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm">
                    <p class="text-xs font-bold text-slate-500">Pending Appointments</p>
                    <p id="kpiPendingAppts" class="mt-1 text-2xl font-extrabold text-amber-600">—</p>
                </div>
                <div class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm">
                    <p class="text-xs font-bold text-slate-500">Critical Glucose Alerts</p>
                    <p id="kpiAlerts" class="mt-1 text-2xl font-extrabold text-rose-600">0</p>
                </div>
                <div class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm">
                    <p class="text-xs font-bold text-slate-500">Active Clinic Plan</p>
                    <p id="kpiPlan" class="mt-1 text-lg font-extrabold text-slate-900">Loading...</p>
                </div>
            </section>

            <!-- Critical Glucose Radar (Hypo < 70 / Hyper > 250) -->
            <section id="radarSection" class="hidden rounded-3xl border border-rose-200 bg-rose-50/70 p-5">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-extrabold text-rose-800">⚠ Critical Glucose Radar</h2>
                    <span class="text-[11px] font-bold text-rose-600">&lt; 70 or &gt; 250 mg/dL</span>
                </div>
                <div id="radarList" class="mt-3 grid gap-2 sm:grid-cols-2 lg:grid-cols-3"></div>
            </section>

            <!-- Patients Directory -->
            <section class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 class="text-xl font-extrabold text-slate-900">Pediatric Diabetes Patients</h1>
                        <p class="mt-0.5 text-xs font-semibold text-slate-500">Select a child to review logs, adjust insulin treatment plans, or award XP.</p>
                    </div>
                    <input id="patientSearch" type="text" placeholder="Search patient by name..."
                           class="w-full rounded-xl border border-slate-200 px-4 py-2 text-sm font-medium outline-none focus:border-indigo-500 sm:w-64">
                </div>

                <div id="patientsList" class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    <div class="rounded-2xl border border-dashed border-slate-200 p-4 text-sm text-slate-400">
                        Loading patients...
                    </div>
                </div>
            </section>

            <!-- Selected Patient Clinical Workspace -->
            <section id="patientWorkspace" class="hidden space-y-6">
                <!-- Patient Header Banner -->
                <div class="flex flex-col justify-between gap-4 rounded-3xl bg-gradient-to-r from-indigo-600 via-indigo-700 to-cyan-600 p-6 text-white shadow-lg shadow-indigo-200/60 md:flex-row md:items-center">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 id="activePatientName" class="text-2xl font-extrabold"></h2>
                            <span id="activePatientType" class="rounded-full bg-white/20 px-2.5 py-0.5 text-xs font-bold uppercase"></span>
                            <span id="activePatientRegimen" class="rounded-full bg-cyan-400/25 px-2.5 py-0.5 text-xs font-bold uppercase"></span>
                        </div>
                        <p id="activePatientMeta" class="mt-1.5 text-xs font-medium text-indigo-100"></p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5">
                        <button id="openBonusXpBtn" type="button"
                                class="rounded-xl bg-amber-400 px-4 py-2.5 text-xs font-extrabold text-slate-900 shadow-sm transition hover:bg-amber-300">
                            ★ Send Bonus XP Gift
                        </button>
                        <button id="quickAiBriefBtn" type="button"
                                class="rounded-xl bg-white px-4 py-2.5 text-xs font-extrabold text-indigo-700 transition hover:bg-indigo-50">
                            AI Clinical Brief
                        </button>
                        <button id="endCareBtn" type="button"
                                class="rounded-xl border border-white/30 bg-rose-500/85 px-3.5 py-2.5 text-xs font-extrabold text-white transition hover:bg-rose-600">
                            End Care
                        </button>
                    </div>
                </div>

                <!-- Patient Sub-Tabs -->
                <div class="flex flex-wrap gap-2 border-b border-slate-200 pb-3">
                    <button data-tab="logs" class="doc-tab-btn rounded-xl bg-indigo-600 px-4 py-2 text-xs font-extrabold text-white">Health Logs</button>
                    <button data-tab="plan" class="doc-tab-btn rounded-xl bg-white px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-100">Treatment &amp; Insulin Plan</button>
                    <button data-tab="ai" class="doc-tab-btn rounded-xl bg-white px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-100">AI Pre-Visit Brief</button>
                </div>

                <!-- TAB 1: HEALTH LOGS -->
                <div id="doc-tab-logs" class="doc-tab-panel space-y-4">
                    <div class="flex flex-wrap gap-2">
                        <button data-logtype="glucose" class="doc-log-filter rounded-xl bg-indigo-600 px-3.5 py-1.5 text-xs font-bold text-white">Glucose</button>
                        <button data-logtype="meals" class="doc-log-filter rounded-xl border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-bold text-slate-600">Meals &amp; Carbs</button>
                        <button data-logtype="insulin" class="doc-log-filter rounded-xl border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-bold text-slate-600">Insulin Doses</button>
                    </div>

                    <div id="docLogsContainer" class="rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm">
                        <p class="text-sm text-slate-400">Select a log type to inspect patient readings.</p>
                    </div>
                </div>

                <!-- TAB 2: TREATMENT & INSULIN PLAN -->
                <div id="doc-tab-plan" class="doc-tab-panel hidden grid gap-6 lg:grid-cols-5">
                    <!-- Plan Form -->
                    <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm lg:col-span-3">
                        <h3 class="text-base font-extrabold text-slate-900">Create / Update Treatment Plan</h3>
                        <p class="mt-0.5 text-xs text-slate-500">Saving automatically syncs insulin ratios, targets, and basal settings to the child's profile.</p>

                        <form id="treatmentPlanForm" class="mt-4 space-y-3.5">
                            <div>
                                <label class="mb-1 block text-xs font-bold text-slate-600">Plan Title *</label>
                                <input name="title" type="text" required placeholder="e.g. Type 1 Basal-Bolus Adjustment"
                                       class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500">
                            </div>

                            <div>
                                <label class="mb-1 block text-xs font-bold text-slate-600">Clinical Instructions *</label>
                                <textarea name="instructions" rows="3" required placeholder="Check glucose before meals &amp; bedtime. Treat hypo (&lt;70) with 15g fast carbs."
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
                                    <input name="insulin_carb_ratio" type="number" step="0.5" min="1" max="50" placeholder="15"
                                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500">
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-bold text-slate-600">ISF (mg/dL / 1u)</label>
                                    <input name="insulin_sensitivity_factor" type="number" step="1" min="10" max="200" placeholder="50"
                                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500">
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-bold text-slate-600">Target Glucose</label>
                                    <input name="target_glucose" type="number" min="70" max="180" value="110"
                                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500">
                                </div>
                            </div>

                            <div class="grid gap-3 sm:grid-cols-3">
                                <div>
                                    <label class="mb-1 block text-xs font-bold text-slate-600">Basal Units</label>
                                    <input name="basal_dose_units" type="number" step="0.5" min="0" max="100" placeholder="8.5"
                                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500">
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-bold text-slate-600">Basal Time</label>
                                    <input name="basal_time" type="time" value="21:00"
                                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500">
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-bold text-slate-600">Daily Carb Goal (g)</label>
                                    <input name="daily_carb_goal" type="number" min="30" max="400" placeholder="150"
                                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500">
                                </div>
                            </div>

                            <button id="savePlanBtn" type="submit"
                                    class="w-full rounded-xl bg-indigo-600 py-3 text-xs font-extrabold text-white shadow-sm transition hover:bg-indigo-700">
                                Save &amp; Activate Treatment Plan
                            </button>
                        </form>
                    </div>

                    <!-- Plan History -->
                    <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm lg:col-span-2">
                        <h3 class="text-base font-extrabold text-slate-900">Active &amp; Previous Plans</h3>
                        <div id="plansHistory" class="mt-4 space-y-3 text-xs text-slate-500">
                            Loading plans...
                        </div>
                    </div>
                </div>

                <!-- TAB 3: AI CLINICAL BRIEF -->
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

        <!-- ==================== PAGE 2: APPOINTMENTS ==================== -->
        <div id="page-appointments" class="page-view hidden space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm">
                <div>
                    <h1 class="text-xl font-extrabold text-slate-900">Consultation Requests &amp; Visits</h1>
                    <p class="mt-0.5 text-xs text-slate-500">Confirm bookings, verify CliQ receipts, join online sessions, or mark visits completed.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button data-status="all" class="appt-filter rounded-xl bg-indigo-600 px-3.5 py-1.5 text-xs font-bold text-white">All</button>
                    <button data-status="pending" class="appt-filter rounded-xl border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-bold text-slate-600">Pending</button>
                    <button data-status="confirmed" class="appt-filter rounded-xl border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-bold text-slate-600">Confirmed</button>
                    <button data-status="completed" class="appt-filter rounded-xl border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-bold text-slate-600">Completed</button>
                </div>
            </div>

            <div id="doctorAppointmentsList" class="space-y-3">
                <div class="rounded-3xl border border-dashed border-slate-200 bg-white p-8 text-center text-sm text-slate-400">
                    Loading appointments...
                </div>
            </div>
        </div>

        <!-- ==================== PAGE 3: WEEKLY SCHEDULE ==================== -->
        <div id="page-schedule" class="page-view hidden grid gap-6 lg:grid-cols-5">
            <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm lg:col-span-2">
                <h2 class="text-lg font-extrabold text-slate-900">Add Availability Slot</h2>
                <p class="mt-0.5 text-xs text-slate-500">Define your weekly hours so guardians can book open time slots.</p>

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

        <!-- ==================== PAGE 4: PROFILE & SUBSCRIPTION ==================== -->
        <div id="page-profile" class="page-view hidden grid gap-6 lg:grid-cols-5">
            <!-- Doctor Profile Form -->
            <div class="rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm lg:col-span-3">
                <h2 class="text-lg font-extrabold text-slate-900">Doctor Clinical Profile</h2>
                <p class="mt-0.5 text-xs text-slate-500">Update your consultation fees, CliQ alias, clinic address, and bio.</p>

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

                    <div class="grid gap-3 sm:grid-cols-3">
                        <div>
                            <label class="mb-1 block text-xs font-bold text-slate-600">Consultation Mode</label>
                            <select name="consultation_mode" id="profMode" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:border-indigo-500">
                                <option value="both">Both</option>
                                <option value="online_only">Online Only</option>
                                <option value="clinic_only">Clinic Only</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-bold text-slate-600">Online Fee (JOD)</label>
                            <input name="online_fee" id="profOnlineFee" type="number" step="0.5" min="0"
                                   class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-indigo-500">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-bold text-slate-600">Clinic Fee (JOD)</label>
                            <input name="clinic_fee" id="profClinicFee" type="number" step="0.5" min="0"
                                   class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm outline-none focus:border-indigo-500">
                        </div>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-bold text-slate-600">CliQ Alias (For Direct Fees)</label>
                            <input name="cliq_alias" id="profCliq" type="text" placeholder="e.g. DR.AHMAD"
                                   class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-bold text-slate-600">Clinic Address</label>
                            <input name="clinic_address" id="profAddress" type="text" placeholder="Amman — Khalda Medical Center"
                                   class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none focus:border-indigo-500">
                        </div>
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

            <!-- Doctor Subscription Card -->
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
    </main>
</div>

<!-- ==================== MODAL: SEND BONUS XP GIFT ==================== -->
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

<script>
    const token = localStorage.getItem('tawazun_token');
    const role = localStorage.getItem('tawazun_role');
    const user = JSON.parse(localStorage.getItem('tawazun_user') || '{}');

    if (!token || role !== 'doctor') {
        window.location.href = '/login?role=doctor';
    }

    document.getElementById('doctorName').textContent = `Dr. ${user.name || 'Specialist'}`;

    const DAY_NAMES = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
    let isDoctorApproved = false;
    let patients = [];
    let activePatient = null;
    let activePatientDetails = null;
    let activeLogType = 'glucose';
    let allAppointments = [];
    let apptFilter = 'all';

    const Toast = Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 3500,
        timerProgressBar: true,
    });

    const showToast = (msg, isError = false) => {
        Toast.fire({ icon: isError ? 'error' : 'success', title: msg });
    };

    const api = async (url, options = {}) => {
        const headers = {
            'Accept': 'application/json',
            'Authorization': `Bearer ${token}`,
            ...(options.headers || {}),
        };
        if (!(options.body instanceof FormData)) {
            headers['Content-Type'] = 'application/json';
        }
        const res = await fetch(url, { ...options, headers });
        const data = await res.json().catch(() => ({}));
        if (res.status === 401) {
            localStorage.clear();
            window.location.href = '/login?role=doctor';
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

    // ==================== PAGE NAVIGATION ====================
    window.switchPage = (pageName) => {
        document.querySelectorAll('.page-view').forEach(p => p.classList.add('hidden'));
        document.getElementById('page-' + pageName).classList.remove('hidden');

        document.querySelectorAll('.page-nav-btn').forEach(b => {
            const active = b.dataset.page === pageName;
            b.className = active
                ? 'page-nav-btn rounded-lg bg-white px-3.5 py-1.5 text-xs font-extrabold text-indigo-700 shadow-sm'
                : 'page-nav-btn rounded-lg px-3.5 py-1.5 text-xs font-bold text-slate-600 hover:text-indigo-700';
        });

        if (pageName === 'appointments') {
            if (isDoctorApproved) {
                loadAppointments();
            } else {
                document.getElementById('doctorAppointmentsList').innerHTML =
                    '<div class="rounded-3xl border border-amber-200 bg-amber-50 p-6 text-xs font-bold text-amber-800">Appointments unlock automatically once Admin approves your license.</div>';
            }
        }
        if (pageName === 'schedule') {
            if (isDoctorApproved) {
                loadSchedules();
            } else {
                document.getElementById('schedulesList').innerHTML =
                    '<div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs font-bold text-amber-800">Weekly schedule unlocks automatically once Admin approves your license.</div>';
            }
        }
        if (pageName === 'profile') {
            loadDoctorProfile();
            loadDoctorSubscription();
        }
    };

    document.querySelectorAll('.page-nav-btn').forEach(btn => {
        btn.addEventListener('click', () => switchPage(btn.dataset.page));
    });

    // ==================== PATIENTS & CRITICAL RADAR ====================
    const loadPatients = async () => {
        const list = document.getElementById('patientsList');
        try {
            const data = await api('/api/doctor/patients');
            patients = data.patients || data.data || [];
            document.getElementById('kpiPatients').textContent = patients.length;
            renderPatients(patients);
            renderRadar(data.critical_alerts || patients);

            if (patients.length > 0) {
                const keep = activePatient && patients.find(p => p.id === activePatient.id);
                await selectPatient(keep || patients[0]);
            } else {
                document.getElementById('patientWorkspace').classList.add('hidden');
            }
        } catch (err) {
            list.innerHTML = `<div class="col-span-full rounded-2xl bg-rose-50 p-4 text-xs font-bold text-rose-600">${err.message}</div>`;
        }
    };

    const renderRadar = (source) => {
        const alerts = (source || [])
            .map(item => {
                const reading = item.reading_value ?? item.latest_glucose?.reading_value ?? item.glucose_logs?.[0]?.reading_value;
                return {
                    patient_id: item.patient_id || item.id,
                    patient_name: item.patient_name || item.user?.name || 'Patient',
                    reading_value: reading,
                    logged_date: item.logged_date || item.latest_glucose?.logged_date || '',
                    logged_time: item.logged_time || item.latest_glucose?.logged_time || '',
                };
            })
            .filter(a => a.reading_value && (a.reading_value < 70 || a.reading_value > 250));

        document.getElementById('kpiAlerts').textContent = alerts.length;
        const sec = document.getElementById('radarSection');
        if (!alerts.length) {
            sec.classList.add('hidden');
            return;
        }
        sec.classList.remove('hidden');
        document.getElementById('radarList').innerHTML = alerts.map(a => `
            <button type="button" onclick="selectPatientById(${a.patient_id})"
                    class="flex items-center justify-between rounded-2xl border border-rose-200 bg-white px-4 py-3 text-left transition hover:bg-rose-50">
                <div>
                    <p class="text-xs font-extrabold text-slate-900">${a.patient_name}</p>
                    <p class="text-[11px] text-slate-500">${a.logged_date} ${a.logged_time}</p>
                </div>
                <span class="rounded-lg bg-rose-100 px-2.5 py-1 text-xs font-extrabold text-rose-700">${a.reading_value} mg/dL</span>
            </button>`).join('');
    };

    const renderPatients = (items) => {
        const list = document.getElementById('patientsList');
        if (!items.length) {
            list.innerHTML = `<div class="col-span-full rounded-2xl border border-dashed border-slate-300 p-6 text-center text-sm text-slate-500">
                No active pediatric patients yet. Patients appear here once an appointment is confirmed.
            </div>`;
            return;
        }
        list.innerHTML = items.map(p => {
            const isSelected = activePatient && activePatient.id === p.id;
            const latestG = p.latest_glucose?.reading_value ?? p.glucose_logs?.[0]?.reading_value;
            const isCritical = latestG && (latestG < 70 || latestG > 250);
            return `
                <button type="button" onclick="selectPatientById(${p.id})"
                        class="flex items-center justify-between rounded-2xl border p-4 text-left transition ${
                            isSelected ? 'border-indigo-500 bg-indigo-50/70 ring-2 ring-indigo-200' : 'border-slate-200 bg-white hover:border-indigo-300'
                        }">
                    <div>
                        <p class="font-extrabold text-slate-900">${p.user?.name || 'Patient'}</p>
                        <p class="mt-0.5 text-xs font-bold text-indigo-600 uppercase">${p.diabetes_type || 'diabetes'}</p>
                    </div>
                    <div class="text-right">
                        <span class="rounded-lg px-2 py-0.5 text-[11px] font-extrabold ${
                            isCritical ? 'bg-rose-100 text-rose-700' : 'bg-slate-100 text-slate-600'
                        }">${latestG ? latestG + ' mg/dL' : 'No log'}</span>
                        <p class="mt-1 text-[11px] text-slate-400">HbA1c: ${p.hba1c_latest ?? '—'}%</p>
                    </div>
                </button>`;
        }).join('');
    };

    document.getElementById('patientSearch').addEventListener('input', (e) => {
        const q = e.target.value.toLowerCase();
        renderPatients(patients.filter(p => (p.user?.name || '').toLowerCase().includes(q)));
    });

    window.selectPatientById = (id) => {
        const found = patients.find(p => p.id === id);
        if (found) selectPatient(found);
    };

    const selectPatient = async (p) => {
        activePatient = p;
        renderPatients(patients);
        document.getElementById('patientWorkspace').classList.remove('hidden');
        document.getElementById('aiBriefBox').textContent =
            'Click "Generate Clinical Brief" to analyze this child\'s recent clinical records.';

        try {
            const data = await api(`/api/doctor/patients/${p.id}`);
            activePatientDetails = data;
            const full = data.patient || data;

            document.getElementById('activePatientName').textContent = full.user?.name || p.user?.name || 'Child';
            document.getElementById('activePatientType').textContent = full.diabetes_type || 'diabetes';
            document.getElementById('activePatientRegimen').textContent = (full.insulin_regimen || 'none').replace('_', ' ');

            const growth = [
                full.height_cm ? `${full.height_cm} cm` : null,
                full.current_weight ? `${full.current_weight} kg` : null,
                full.emergency_contact ? `Emergency: ${full.emergency_contact}` : null,
            ].filter(Boolean).join(' · ');

            document.getElementById('activePatientMeta').textContent =
                `Target Glucose: ${full.target_glucose ?? 110} mg/dL · HbA1c: ${full.hba1c_latest ?? '—'}%` + (growth ? ` · ${growth}` : '');

            const form = document.getElementById('treatmentPlanForm');
            form.insulin_regimen.value = full.insulin_regimen || 'basal_bolus';
            form.insulin_timing.value = full.insulin_timing || 'before_meal';
            form.insulin_carb_ratio.value = full.insulin_carb_ratio ?? '';
            form.insulin_sensitivity_factor.value = full.insulin_sensitivity_factor ?? '';
            form.target_glucose.value = full.target_glucose ?? 110;
            form.basal_dose_units.value = full.basal_dose_units ?? '';
            form.basal_time.value = full.basal_time ? full.basal_time.slice(0, 5) : '21:00';
            form.daily_carb_goal.value = full.daily_carb_goal ?? '';

            renderPatientLogs(activeLogType);
            renderTreatmentPlans();
        } catch (err) {
            showToast(err.message, true);
        }
    };

    // ==================== PATIENT LOGS ====================
    const renderPatientLogs = (type) => {
        activeLogType = type;
        const container = document.getElementById('docLogsContainer');
        if (!activePatientDetails) {
            container.innerHTML = '<p class="text-xs text-slate-400">Select a patient first.</p>';
            return;
        }

        const p = activePatientDetails.patient || activePatientDetails;
        const logsObj = activePatientDetails.logs || {};
        let rows = [];

        if (type === 'glucose') {
            rows = logsObj.glucose || activePatientDetails.glucose_logs || p.glucose_logs || p.glucoseLogs || [];
        } else if (type === 'meals') {
            rows = logsObj.meals || activePatientDetails.meal_logs || p.meal_logs || p.mealLogs || [];
        } else if (type === 'insulin') {
            rows = logsObj.insulin || activePatientDetails.insulin_logs || p.insulin_logs || p.insulinLogs || [];
        }

        if (!Array.isArray(rows) || !rows.length) {
            container.innerHTML = `<p class="text-sm text-slate-400">No ${type} logs recorded yet.</p>`;
            return;
        }

        container.innerHTML = `<div class="divide-y divide-slate-100">${rows.slice(0, 20).map(r => {
            let badgeClass = 'bg-slate-100 text-slate-600';
            if (type === 'glucose') {
                if (r.reading_value < 70) badgeClass = 'bg-rose-100 text-rose-700';
                else if (r.reading_value > 180) badgeClass = 'bg-amber-100 text-amber-800';
                else badgeClass = 'bg-emerald-100 text-emerald-700';
            }
            const title = r.food_name
                ? `${r.food_name} (${r.carbs_grams ?? 0}g carbs · ${r.sugar_grams ?? 0}g sugar)`
                : r.reading_value
                    ? `${r.reading_value} mg/dL`
                    : `${r.units ?? 0} units`;
            return `
                <div class="flex items-center justify-between py-3 text-sm">
                    <div>
                        <p class="font-bold text-slate-800">${title}</p>
                        <p class="text-xs text-slate-400">${r.logged_date || ''} ${r.logged_time || ''} ${r.notes ? '· ' + r.notes : ''}</p>
                    </div>
                    <span class="rounded-lg px-2.5 py-1 text-xs font-bold ${badgeClass}">
                        ${r.meal_type || r.measurement_time || r.insulin_type || type}
                    </span>
                </div>`;
        }).join('')}</div>`;
    };

    document.querySelectorAll('.doc-log-filter').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.doc-log-filter').forEach(b => {
                b.className = 'doc-log-filter rounded-xl border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-bold text-slate-600';
            });
            btn.className = 'doc-log-filter rounded-xl bg-indigo-600 px-3.5 py-1.5 text-xs font-bold text-white';
            renderPatientLogs(btn.dataset.logtype);
        });
    });

    // ==================== TREATMENT PLANS ====================
    const renderTreatmentPlans = () => {
        const box = document.getElementById('plansHistory');
        const p = activePatientDetails?.patient || activePatientDetails || {};
        const plans = activePatientDetails?.treatment_plans || p.treatment_plans || p.treatmentPlans || [];

        if (!plans.length) {
            box.innerHTML = '<p class="text-xs text-slate-400">No treatment plans saved yet.</p>';
            return;
        }
        box.innerHTML = plans.map(pl => `
            <div class="rounded-2xl border p-4 ${pl.is_active ? 'border-indigo-300 bg-indigo-50/50' : 'border-slate-100 bg-slate-50'}">
                <div class="flex items-center justify-between">
                    <p class="font-extrabold text-slate-900">${pl.title}</p>
                    ${pl.is_active ? '<span class="rounded-full bg-indigo-600 px-2.5 py-0.5 text-[10px] font-bold text-white">Active</span>' : ''}
                </div>
                <p class="mt-1 text-slate-600">${pl.instructions}</p>
                <p class="mt-2 text-[11px] font-bold text-slate-500">
                    Regimen: ${pl.insulin_regimen} · ICR: ${pl.insulin_carb_ratio ?? '—'} · ISF: ${pl.insulin_sensitivity_factor ?? '—'} · Basal: ${pl.basal_dose_units ?? '—'}u
                </p>
            </div>`).join('');
    };

    document.getElementById('treatmentPlanForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!activePatient) return;
        const btn = document.getElementById('savePlanBtn');
        btn.disabled = true;
        try {
            const payload = Object.fromEntries(new FormData(e.target).entries());
            Object.keys(payload).forEach(k => { if (payload[k] === '') delete payload[k]; });
            await api(`/api/doctor/patients/${activePatient.id}/treatment-plans`, {
                method: 'POST',
                body: JSON.stringify(payload),
            });
            showToast('Treatment plan saved & synced to patient!');
            await selectPatient(activePatient);
        } catch (err) {
            showToast(err.message, true);
        } finally {
            btn.disabled = false;
        }
    });

    // ==================== END CARE ====================
    document.getElementById('endCareBtn').onclick = async () => {
        if (!activePatient) return;
        const result = await Swal.fire({
            title: 'End care for this patient?',
            text: 'You will no longer see this child in your active roster unless they book again.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#e11d48',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Yes, end care',
        });
        if (!result.isConfirmed) return;

        try {
            await api(`/api/doctor/patients/${activePatient.id}/end-care`, { method: 'PATCH' });
            showToast('Patient care ended.');
            activePatient = null;
            activePatientDetails = null;
            await loadPatients();
        } catch (err) {
            showToast(err.message, true);
        }
    };

    // ==================== AI CLINICAL BRIEF ====================
    const fetchAiBrief = async () => {
        if (!activePatient) return;
        const box = document.getElementById('aiBriefBox');
        box.textContent = 'Generating AI pediatric clinical brief...';
        try {
            const res = await api(`/api/ai/doctor/patients/${activePatient.id}/brief`);
            box.textContent = typeof res.brief === 'string'
                ? res.brief
                : (res.summary || JSON.stringify(res, null, 2));
        } catch (err) {
            box.textContent = err.message;
            showToast(err.message, true);
        }
    };

    document.getElementById('generateBriefBtn').onclick = fetchAiBrief;
    document.getElementById('quickAiBriefBtn').onclick = () => {
        document.querySelector('.doc-tab-btn[data-tab="ai"]').click();
        fetchAiBrief();
    };

    // ==================== BONUS XP GIFT MODAL ====================
    const bonusModal = document.getElementById('bonusXpModal');
    const toggleBonusModal = (show) => {
        bonusModal.classList.toggle('hidden', !show);
        bonusModal.classList.toggle('flex', show);
    };
    document.getElementById('openBonusXpBtn').onclick = () => toggleBonusModal(true);
    document.getElementById('closeBonusModalBtn').onclick = () => toggleBonusModal(false);
    document.getElementById('cancelBonusModalBtn').onclick = () => toggleBonusModal(false);

    document.getElementById('bonusXpForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!activePatient) return;
        const btn = document.getElementById('sendBonusBtn');
        btn.disabled = true;
        try {
            const payload = Object.fromEntries(new FormData(e.target).entries());
            await api(`/api/doctor/patients/${activePatient.id}/bonus`, {
                method: 'POST',
                body: JSON.stringify(payload),
            });
            e.target.reset();
            toggleBonusModal(false);
            showToast('Bonus XP Gift sent to the child!');
        } catch (err) {
            showToast(err.message, true);
        } finally {
            btn.disabled = false;
        }
    });

    // Patient Sub-Tabs
    document.querySelectorAll('.doc-tab-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.doc-tab-btn').forEach(b => {
                b.className = 'doc-tab-btn rounded-xl bg-white px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-100';
            });
            btn.className = 'doc-tab-btn rounded-xl bg-indigo-600 px-4 py-2 text-xs font-extrabold text-white';
            document.querySelectorAll('.doc-tab-panel').forEach(p => p.classList.add('hidden'));
            document.getElementById('doc-tab-' + btn.dataset.tab).classList.remove('hidden');
        });
    });

    // ==================== APPOINTMENTS ====================
    const loadAppointments = async () => {
        const list = document.getElementById('doctorAppointmentsList');
        try {
            const data = await api('/api/doctor/appointments');
            allAppointments = data.appointments || data.data || [];
            document.getElementById('kpiPendingAppts').textContent =
                allAppointments.filter(a => a.status === 'pending').length;
            renderAppointments();
        } catch (err) {
            list.innerHTML = `<div class="rounded-2xl bg-rose-50 p-4 text-xs font-bold text-rose-600">${err.message}</div>`;
        }
    };

    const renderAppointments = () => {
        const list = document.getElementById('doctorAppointmentsList');
        const filtered = apptFilter === 'all'
            ? allAppointments
            : allAppointments.filter(a => a.status === apptFilter);

        if (!filtered.length) {
            list.innerHTML = `<div class="rounded-3xl border border-dashed border-slate-200 bg-white p-8 text-center text-sm text-slate-400">
                No ${apptFilter === 'all' ? '' : apptFilter} appointments found.
            </div>`;
            return;
        }

        const badgeMap = {
            pending: 'bg-amber-100 text-amber-800',
            confirmed: 'bg-indigo-100 text-indigo-700',
            completed: 'bg-emerald-100 text-emerald-700',
            cancelled: 'bg-rose-100 text-rose-700',
        };

        list.innerHTML = filtered.map(a => `
            <div class="flex flex-col justify-between gap-4 rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm sm:flex-row sm:items-center">
                <div>
                    <div class="flex items-center gap-2">
                        <h3 class="text-base font-extrabold text-slate-900">${a.patient?.user?.name || 'Patient'}</h3>
                        <span class="rounded-full px-2.5 py-0.5 text-[11px] font-extrabold uppercase ${badgeMap[a.status] || 'bg-slate-100 text-slate-600'}">${a.status}</span>
                    </div>
                    <p class="mt-1 text-xs font-medium text-slate-500">
                        📅 ${a.appointment_date || ''} · 🕒 ${a.appointment_time || a.start_time || ''} · ${(a.type || a.consultation_type || 'online').toUpperCase()}
                    </p>
                    ${a.notes ? `<p class="mt-1 text-xs text-slate-600">Notes: ${a.notes}</p>` : ''}
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    ${a.meeting_url && a.status === 'confirmed'
                        ? `<a href="${a.meeting_url}" target="_blank" class="rounded-xl bg-cyan-600 px-3.5 py-2 text-xs font-extrabold text-white hover:bg-cyan-700">Join Video</a>`
                        : ''}
                    ${a.status === 'pending'
                        ? `<button type="button" onclick="updateApptStatus(${a.id}, 'confirmed')" class="rounded-xl bg-indigo-600 px-3.5 py-2 text-xs font-extrabold text-white hover:bg-indigo-700">Confirm</button>`
                        : ''}
                    ${a.status === 'confirmed'
                        ? `<button type="button" onclick="updateApptStatus(${a.id}, 'completed')" class="rounded-xl bg-emerald-600 px-3.5 py-2 text-xs font-extrabold text-white hover:bg-emerald-700">Complete</button>`
                        : ''}
                    ${(a.status === 'pending' || a.status === 'confirmed')
                        ? `<button type="button" onclick="updateApptStatus(${a.id}, 'cancelled')" class="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2 text-xs font-bold text-rose-600 hover:bg-rose-100">Cancel</button>`
                        : ''}
                </div>
            </div>`).join('');
    };

    document.querySelectorAll('.appt-filter').forEach(btn => {
        btn.addEventListener('click', () => {
            apptFilter = btn.dataset.status;
            document.querySelectorAll('.appt-filter').forEach(b => {
                b.className = 'appt-filter rounded-xl border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-bold text-slate-600';
            });
            btn.className = 'appt-filter rounded-xl bg-indigo-600 px-3.5 py-1.5 text-xs font-bold text-white';
            renderAppointments();
        });
    });

    window.updateApptStatus = async (id, status) => {
        const result = await Swal.fire({
            title: `Mark appointment as ${status}?`,
            icon: status === 'cancelled' ? 'warning' : 'question',
            showCancelButton: true,
            confirmButtonColor: status === 'cancelled' ? '#e11d48' : '#4f46e5',
            cancelButtonColor: '#64748b',
            confirmButtonText: `Yes, ${status}`,
        });
        if (!result.isConfirmed) return;

        try {
            await api(`/api/doctor/appointments/${id}/status`, {
                method: 'PATCH',
                body: JSON.stringify({ status }),
            });
            showToast(`Appointment ${status}!`);
            await loadAppointments();
            if (status === 'confirmed') await loadPatients();
        } catch (err) {
            showToast(err.message, true);
        }
    };

    // ==================== WEEKLY SCHEDULE ====================
    const loadSchedules = async () => {
        const list = document.getElementById('schedulesList');
        try {
            const data = await api('/api/doctor/schedules');
            const items = data.schedules || data.data || [];
            if (!items.length) {
                list.innerHTML = '<p class="text-sm text-slate-400">No availability slots configured yet.</p>';
                return;
            }
            list.innerHTML = items.map(s => `
                <div class="flex items-center justify-between rounded-2xl border border-slate-100 bg-slate-50 p-4">
                    <div>
                        <p class="font-extrabold text-slate-900">${DAY_NAMES[s.day_of_week] ?? 'Day'}</p>
                        <p class="text-xs text-slate-500">${(s.start_time || '').slice(0, 5)} – ${(s.end_time || '').slice(0, 5)} · ${s.slot_duration_minutes} min · ${(s.session_type || 'both').replace('_', ' ')}</p>
                    </div>
                    <button type="button" onclick="deleteSchedule(${s.id})"
                            class="rounded-xl border border-rose-200 bg-white px-3 py-1.5 text-xs font-bold text-rose-600 hover:bg-rose-50">
                        Remove
                    </button>
                </div>`).join('');
        } catch (err) {
            list.innerHTML = `<p class="text-xs text-rose-500">${err.message}</p>`;
        }
    };

    document.getElementById('scheduleForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!isDoctorApproved) {
            showToast('Schedule unlocks once Admin approves your license.', true);
            return;
        }
        const btn = document.getElementById('addScheduleBtn');
        btn.disabled = true;
        try {
            const payload = Object.fromEntries(new FormData(e.target).entries());
            await api('/api/doctor/schedules', { method: 'POST', body: JSON.stringify(payload) });
            showToast('Schedule slot added!');
            await loadSchedules();
        } catch (err) {
            showToast(err.message, true);
        } finally {
            btn.disabled = false;
        }
    });

    window.deleteSchedule = async (id) => {
        const result = await Swal.fire({
            title: 'Remove this time block?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#e11d48',
            confirmButtonText: 'Yes, remove',
        });
        if (!result.isConfirmed) return;

        try {
            await api(`/api/doctor/schedules/${id}`, { method: 'DELETE' });
            showToast('Schedule block removed.');
            await loadSchedules();
        } catch (err) {
            showToast(err.message, true);
        }
    };

    // ==================== PROFILE & SUBSCRIPTIONS ====================
    const loadDoctorProfile = async () => {
        try {
            const data = await api('/api/doctor/profile');
            const d = data.doctor || data;
            document.getElementById('profSpec').value = d.specialization || '';
            document.getElementById('profExp').value = d.experience_years ?? 0;
            document.getElementById('profMode').value = d.consultation_mode || 'both';
            document.getElementById('profOnlineFee').value = d.online_fee ?? 0;
            document.getElementById('profClinicFee').value = d.clinic_fee ?? 0;
            document.getElementById('profCliq').value = d.cliq_alias || '';
            document.getElementById('profAddress').value = d.clinic_address || '';
            document.getElementById('profBio').value = d.bio || '';

            isDoctorApproved = d.status === 'approved';

            const badge = document.getElementById('doctorStatusBadge');
            badge.classList.remove('hidden');
            if (isDoctorApproved) {
                badge.textContent = 'Verified';
                badge.className = 'rounded-full bg-emerald-100 px-2.5 py-1 text-[11px] font-extrabold uppercase text-emerald-700';
                document.getElementById('pendingBanner').classList.add('hidden');
            } else {
                badge.textContent = d.status || 'Pending';
                badge.className = 'rounded-full bg-amber-100 px-2.5 py-1 text-[11px] font-extrabold uppercase text-amber-800';
                document.getElementById('pendingBanner').classList.remove('hidden');
            }
            return isDoctorApproved;
        } catch {
            return false;
        }
    };

    document.getElementById('doctorProfileForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const btn = document.getElementById('saveProfileBtn');
        btn.disabled = true;
        try {
            const payload = Object.fromEntries(new FormData(e.target).entries());
            await api('/api/doctor/profile', { method: 'PUT', body: JSON.stringify(payload) });
            showToast('Profile updated successfully!');
        } catch (err) {
            showToast(err.message, true);
        } finally {
            btn.disabled = false;
        }
    });

    const loadDoctorSubscription = async () => {
        try {
            const [cur, plansRes] = await Promise.all([
                api('/api/subscriptions/current'),
                api('/api/subscriptions/plans'),
            ]);
            const active = cur.active_subscription;
            const plans = (plansRes.plans || plansRes.data || []).filter(p => p.target_role === 'doctor');
            const cancelBtn = document.getElementById('docCancelPlanBtn');

            if (active && Number(active.plan?.price || 0) > 0) {
                document.getElementById('kpiPlan').textContent = active.plan.name;
                document.getElementById('docPlanName').textContent = active.plan.name;
                document.getElementById('docPlanMeta').textContent = `Valid until ${active.to_date}`;
                document.getElementById('docPlanBadge').textContent =
                    active.status === 'cancelled' ? 'Cancelled (No Renewal)' : 'Active';
                cancelBtn.classList.toggle('hidden', active.status === 'cancelled');
            } else {
                document.getElementById('kpiPlan').textContent = active?.is_trial ? 'AI Trial' : 'Starter';
                document.getElementById('docPlanName').textContent = active?.plan?.name || 'Starter Clinic';
                document.getElementById('docPlanMeta').textContent = 'Upgrade to unlock unlimited patients & AI Clinical Briefs.';
                document.getElementById('docPlanBadge').textContent = active?.is_trial ? '1-Month Free Trial' : 'Free Tier';
                cancelBtn.classList.add('hidden');
            }

            const isPaidActive = active && Number(active.plan?.price || 0) > 0;
            document.getElementById('docPlansContainer').innerHTML = plans.map(pl => `
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="font-extrabold text-slate-900">${pl.name}</p>
                            <p class="text-xs font-bold text-indigo-600">${pl.price} JOD / ${pl.duration} days</p>
                        </div>
                        <button type="button" ${isPaidActive ? 'disabled' : ''}
                                onclick="checkoutDoctorPlan(${pl.id}, '${pl.slug}')"
                                class="rounded-xl px-4 py-2 text-xs font-extrabold transition ${
                                    isPaidActive
                                        ? 'cursor-not-allowed bg-slate-100 text-slate-400'
                                        : 'bg-indigo-600 text-white hover:bg-indigo-700'
                                }">
                            ${active?.plan?.slug === pl.slug ? 'Current' : 'Subscribe'}
                        </button>
                    </div>
                </div>`).join('');
        } catch {}
    };

    window.checkoutDoctorPlan = async (planId, slug) => {
        try {
            const res = await api('/api/subscriptions/stripe/checkout', {
                method: 'POST',
                body: JSON.stringify({ plan_id: planId, sub_id: planId, plan_slug: slug }),
            });
            window.location.href = res.checkout_url;
        } catch (err) {
            showToast(err.message, true);
        }
    };

    document.getElementById('docCancelPlanBtn').onclick = async () => {
        const result = await Swal.fire({
            title: 'Cancel Clinic Subscription?',
            text: 'You will keep full access until the end of your billing cycle without renewal.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#e11d48',
            confirmButtonText: 'Yes, cancel',
        });
        if (!result.isConfirmed) return;

        try {
            const res = await api('/api/subscriptions/cancel', { method: 'POST' });
            showToast(res.message || 'Subscription cancelled.');
            await loadDoctorSubscription();
        } catch (err) {
            showToast(err.message, true);
        }
    };

    // ==================== LOGOUT & INIT ====================
    document.getElementById('logoutBtn').onclick = async () => {
        try { await api('/api/auth/logout', { method: 'POST' }); } catch {}
        localStorage.clear();
        window.location.href = '/portal';
    };

    const initDoctorDashboard = async () => {
        const params = new URLSearchParams(window.location.search);
        const sessionId = params.get('stripe_session_id');
        if (sessionId) {
            switchPage('profile');
            try {
                const res = await api('/api/subscriptions/stripe/verify', {
                    method: 'POST',
                    body: JSON.stringify({ session_id: sessionId }),
                });
                showToast(res.message || 'Clinic plan activated!');
            } catch (err) {
                showToast(err.message, true);
            }
            window.history.replaceState({}, '', '/doctor/dashboard');
        } else if (params.get('stripe_canceled')) {
            switchPage('profile');
            showToast('Stripe checkout was canceled.', true);
            window.history.replaceState({}, '', '/doctor/dashboard');
        }

        const approved = await loadDoctorProfile();
        await loadDoctorSubscription();

        if (approved) {
            await Promise.all([loadPatients(), loadAppointments()]);
        } else {
            document.getElementById('kpiPatients').textContent = '0';
            document.getElementById('kpiPendingAppts').textContent = '0';
            document.getElementById('patientsList').innerHTML =
                '<div class="col-span-full rounded-2xl border border-amber-200 bg-amber-50 p-5 text-xs font-bold text-amber-800">Patients & appointments unlock automatically once Admin approves your license.</div>';
        }
    };

    initDoctorDashboard();
</script>
@endsection