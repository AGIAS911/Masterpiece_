(function () {
    const app = window.GuardianApp;
    if (!app) return;

    const { api, showToast, escapeHtml, formatDoctorName, formatDate, formatTime, formatDateTime, urls } = app;

    const params = new URLSearchParams(window.location.search);
    if (params.get('stripe_session_id') || params.get('stripe_canceled')) {
        window.location.replace(urls.plans + window.location.search);
        return;
    }

    let dependents = [];
    let activeChild = null;
    let activeOverview = null;
    let activeLogType = 'timeline';
    let alertsEnabled = false;
    let pendingAiAnalysis = null;
    let pendingAiMeta = null;

    const formatLabel = (raw) => String(raw || '')
        .replace(/_/g, ' ')
        .replace(/\b\w/g, (c) => c.toUpperCase());

    const glucoseColorClass = (val) => {
        const num = Number(val);
        if (num < 70 || num > 250) return 'bg-rose-100 text-rose-700';
        if (num > 180) return 'bg-amber-100 text-amber-800';
        return 'bg-emerald-100 text-emerald-700';
    };

    const statusPill = (status) => {
        if (status === 'pending') {
            return '<span class="rounded-md bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-700">Pending</span>';
        }
        return '';
    };

    const renderFamilyAlerts = (enabled, alerts) => {
        const sec = document.getElementById('familyAlertsSection');
        const locked = document.getElementById('familyAlertsLocked');
        const kpi = document.getElementById('kpiFamilyAlerts');

        if (!enabled) {
            sec.classList.add('hidden');
            locked.classList.remove('hidden');
            kpi.textContent = 'Locked';
            return;
        }

        locked.classList.add('hidden');
        const list = Array.isArray(alerts) ? alerts : [];
        kpi.textContent = String(list.length);

        if (!list.length) {
            sec.classList.add('hidden');
            return;
        }

        sec.classList.remove('hidden');
        document.getElementById('familyAlertsList').innerHTML = list.map((a) => {
            const isCritical = a.severity === 'critical';
            const when = a.logged_date ? formatDateTime(a.logged_date, a.logged_time) : '';
            return `
                <button type="button" onclick="selectChildById(${a.patient_id})"
                    class="flex items-start justify-between gap-3 rounded-2xl border bg-white px-4 py-3 text-left transition ${
                        isCritical ? 'border-rose-200 hover:bg-rose-50' : 'border-amber-200 hover:bg-amber-50'
                    }">
                    <div>
                        <p class="text-xs font-extrabold text-slate-900">${escapeHtml(a.child_name)}</p>
                        <p class="mt-0.5 text-[11px] font-bold ${isCritical ? 'text-rose-700' : 'text-amber-700'}">${escapeHtml(a.title)}</p>
                        <p class="mt-0.5 text-[11px] text-slate-500">${escapeHtml(a.detail)}${when ? ' · ' + escapeHtml(when) : ''}</p>
                    </div>
                    <span class="shrink-0 rounded-lg px-2 py-0.5 text-[10px] font-extrabold uppercase ${
                        isCritical ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-800'
                    }">${escapeHtml(a.severity)}</span>
                </button>`;
        }).join('');
    };

    const renderChildren = () => {
        const list = document.getElementById('childrenList');
        if (!dependents.length) {
            list.innerHTML = `<div class="rounded-2xl border border-dashed border-slate-200 p-5 text-center text-xs text-slate-400">
                No children yet. Click <strong>+ Add</strong> above to create a profile.
            </div>`;
            return;
        }

        list.innerHTML = dependents.map((c) => {
            const isSelected = activeChild && activeChild.id === c.id;
            const xp = c.gamification?.total_xp ?? 0;
            const lvl = c.gamification?.current_level ?? 1;
            const latestG = c.latest_glucose?.reading_value;
            const isCritical = alertsEnabled && latestG && (latestG < 70 || latestG > 250);

            return `
                <button type="button" onclick="selectChildById(${c.id})"
                    class="flex w-full items-center justify-between gap-2 rounded-2xl border p-3.5 text-left transition ${
                        isSelected
                            ? 'border-indigo-500 bg-indigo-50/80 ring-2 ring-indigo-200'
                            : 'border-slate-200/80 bg-white hover:border-indigo-300 hover:bg-slate-50/60'
                    }">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-extrabold text-slate-900">${escapeHtml(c.user?.name || 'Child')}</p>
                        <p class="mt-0.5 font-mono text-[11px] font-bold text-indigo-600">${escapeHtml(c.login_code)}</p>
                    </div>
                    <div class="shrink-0 text-right">
                        <span class="rounded-lg px-2 py-0.5 text-[10px] font-extrabold ${
                            isCritical ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-800'
                        }">${latestG ? latestG + ' mg/dL' : 'Lvl ' + lvl}</span>
                        <p class="mt-1 text-[10px] font-bold text-slate-400">Lvl ${lvl} · ${xp} XP</p>
                    </div>
                </button>`;
        }).join('');
    };

    const renderDoctorBar = (doc) => {
        const bar = document.getElementById('activeDoctorBar');
        if (!doc) {
            bar.innerHTML = `
                <span class="font-semibold text-slate-500">No subscribed follow-up doctor assigned to this child yet.</span>
                <a href="${urls.doctors}" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-[11px] font-extrabold text-white hover:bg-indigo-700">Find a Doctor</a>`;
            return;
        }

        const phone = doc.user?.phone_number || '';
        bar.innerHTML = `
            <div class="flex flex-wrap items-center gap-x-4 gap-y-1">
                <div class="flex items-center gap-1.5">
                    <span class="font-bold text-slate-400">Care Doctor:</span>
                    <span class="font-extrabold text-slate-900">${escapeHtml(formatDoctorName(doc.user?.name))}</span>
                    <span class="rounded-md bg-indigo-50 px-2 py-0.5 text-[10px] font-bold text-indigo-700">${escapeHtml(doc.specialization || 'Specialist')}</span>
                </div>
                ${phone ? `
                    <div class="flex items-center gap-1.5">
                        <span class="font-bold text-slate-400">Phone:</span>
                        <a href="tel:${escapeHtml(phone)}" class="font-extrabold text-indigo-700 hover:underline">${escapeHtml(phone)}</a>
                    </div>` : ''}
            </div>
            <div class="flex items-center gap-2">
                ${phone ? `<a href="tel:${escapeHtml(phone)}" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-[11px] font-extrabold text-white hover:bg-emerald-700">Call Doctor</a>` : ''}
                <a href="${urls.doctors}" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-[11px] font-bold text-slate-700 hover:bg-slate-100">Doctor Profile</a>
            </div>`;
    };

    const renderQuickStats = (data) => {
        const p = data.patient || {};
        const today = data.today_summary || {};
        const latestG = data.latest_glucose?.reading_value;

        document.getElementById('childQuickStats').innerHTML = `
            <div class="rounded-2xl bg-slate-50 px-3.5 py-3">
                <p class="text-[10px] font-bold uppercase text-slate-400">Latest Glucose</p>
                <p class="mt-0.5 text-base font-extrabold text-indigo-700">${latestG ?? '—'} <span class="text-[10px] font-semibold text-slate-400">mg/dL</span></p>
                <p class="text-[10px] font-semibold text-slate-400">${today.glucose_checks_count ?? 0} check(s) today</p>
            </div>
            <div class="rounded-2xl bg-slate-50 px-3.5 py-3">
                <p class="text-[10px] font-bold uppercase text-slate-400">Today's Meals</p>
                <p class="mt-0.5 text-base font-extrabold text-slate-900">${today.meals_count ?? 0} <span class="text-[10px] font-semibold text-slate-400">meals</span></p>
                <p class="text-[10px] font-semibold text-slate-400">${today.carbs_consumed ?? 0}g carbs · ${today.calories_consumed ?? 0} kcal</p>
            </div>
            <div class="rounded-2xl bg-slate-50 px-3.5 py-3">
                <p class="text-[10px] font-bold uppercase text-slate-400">Today's Insulin</p>
                <p class="mt-0.5 text-base font-extrabold text-cyan-700">${today.insulin_units_today ?? 0} <span class="text-[10px] font-semibold text-slate-400">units</span></p>
                <p class="text-[10px] font-semibold text-slate-400">${today.insulin_doses_count ?? 0} dose(s) today</p>
            </div>
            <div class="rounded-2xl bg-slate-50 px-3.5 py-3">
                <p class="text-[10px] font-bold uppercase text-slate-400">Doctor Target</p>
                <p class="mt-0.5 text-base font-extrabold text-emerald-700">${p.target_glucose ?? '—'} <span class="text-[10px] font-semibold text-slate-400">mg/dL</span></p>
                <p class="text-[10px] font-semibold text-slate-400">HbA1c: ${p.hba1c_latest ?? '—'}%</p>
            </div>`;
    };

    const renderChildAlertsBanner = (data) => {
        const banner = document.getElementById('childAlertsBanner');
        const alerts = data.child_alerts || [];

        if (!data.alerts_enabled || !alerts.length) {
            banner.classList.add('hidden');
            banner.innerHTML = '';
            return;
        }

        banner.classList.remove('hidden');
        banner.innerHTML = alerts.map((a) => {
            const isCritical = a.severity === 'critical';
            const when = a.logged_date ? formatDateTime(a.logged_date, a.logged_time) : '';
            return `
                <div class="flex flex-wrap items-center justify-between gap-2 rounded-2xl border px-4 py-3 text-xs ${
                    isCritical
                        ? 'border-rose-200 bg-rose-50 text-rose-800'
                        : 'border-amber-200 bg-amber-50 text-amber-900'
                }">
                    <div>
                        <span class="font-extrabold">${escapeHtml(a.title)}:</span>
                        <span class="ml-1 font-medium">${escapeHtml(a.detail)}</span>
                    </div>
                    ${when ? `<span class="text-[11px] font-bold opacity-80">${escapeHtml(when)}</span>` : ''}
                </div>`;
        }).join('');
    };

    const renderDoctorPlanTab = (data) => {
        const p = data.patient || {};
        const activePlan = data.active_treatment_plan;
        const plans = data.treatment_plans || [];

        const activeBox = document.getElementById('activeTreatmentPlanBox');
        if (!activePlan) {
            activeBox.innerHTML = `
                <div class="rounded-2xl border border-dashed border-slate-200 bg-slate-50/70 p-6 text-center">
                    <p class="text-xs font-extrabold text-slate-700">No treatment plan assigned yet</p>
                    <p class="mt-1 text-xs text-slate-500">Once your child's subscribed doctor saves a treatment plan, all targets, insulin ratios, and instructions appear here.</p>
                </div>`;
        } else {
            activeBox.innerHTML = `
                <div class="space-y-4 rounded-2xl border border-indigo-200 bg-indigo-50/40 p-5">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="rounded-full bg-indigo-600 px-2.5 py-0.5 text-[10px] font-extrabold text-white">Active Plan</span>
                                ${activePlan.doctor_name ? `<span class="text-xs font-bold text-indigo-700">By ${escapeHtml(formatDoctorName(activePlan.doctor_name))}</span>` : ''}
                            </div>
                            <h4 class="mt-2 text-base font-extrabold text-slate-900">${escapeHtml(activePlan.title)}</h4>
                        </div>
                        <span class="text-[11px] font-bold text-slate-500">${escapeHtml(formatDate(activePlan.created_at))}</span>
                    </div>

                    ${activePlan.instructions ? `
                        <div class="rounded-xl bg-white p-3.5 text-xs leading-relaxed text-slate-700">
                            <p class="mb-1 text-[10px] font-extrabold uppercase text-slate-400">Clinical Instructions</p>
                            ${escapeHtml(activePlan.instructions)}
                        </div>` : ''}

                    <div class="grid gap-2.5 sm:grid-cols-3">
                        <div class="rounded-xl bg-white p-3">
                            <p class="text-[10px] font-bold uppercase text-slate-400">Insulin Regimen</p>
                            <p class="mt-0.5 text-xs font-extrabold text-slate-900">${escapeHtml(formatLabel(activePlan.insulin_regimen))}</p>
                            <p class="text-[10px] font-semibold text-slate-500">${escapeHtml(formatLabel(activePlan.insulin_timing || 'As advised'))}</p>
                        </div>
                        <div class="rounded-xl bg-white p-3">
                            <p class="text-[10px] font-bold uppercase text-slate-400">Ratios (ICR / ISF)</p>
                            <p class="mt-0.5 text-xs font-extrabold text-indigo-700">ICR: ${activePlan.insulin_carb_ratio ?? '—'} · ISF: ${activePlan.insulin_sensitivity_factor ?? '—'}</p>
                            <p class="text-[10px] font-semibold text-slate-500">Target: ${activePlan.target_glucose ?? '—'} mg/dL</p>
                        </div>
                        <div class="rounded-xl bg-white p-3">
                            <p class="text-[10px] font-bold uppercase text-slate-400">Basal &amp; Nutrition</p>
                            <p class="mt-0.5 text-xs font-extrabold text-cyan-700">${activePlan.basal_dose_units ? `${activePlan.basal_dose_units}u at ${formatTime(activePlan.basal_time)}` : 'No basal'}</p>
                            <p class="text-[10px] font-semibold text-slate-500">${activePlan.daily_carb_goal ?? '—'}g carbs · ${activePlan.daily_calorie_goal ?? '—'} kcal</p>
                        </div>
                    </div>
                </div>`;
        }

        const historyBox = document.getElementById('treatmentPlansHistoryBox');
        const pastPlans = plans.filter((pl) => !pl.is_active);
        if (!pastPlans.length) {
            historyBox.innerHTML = '<p class="text-xs text-slate-400">No previous plans recorded.</p>';
        } else {
            historyBox.innerHTML = pastPlans.map((pl) => `
                <div class="rounded-2xl border border-slate-100 bg-slate-50 p-3.5">
                    <div class="flex items-center justify-between gap-2">
                        <p class="font-extrabold text-slate-800">${escapeHtml(pl.title)}</p>
                        <span class="text-[10px] font-bold text-slate-400">${escapeHtml(formatDate(pl.created_at))}</span>
                    </div>
                    ${pl.instructions ? `<p class="mt-1 text-slate-600">${escapeHtml(pl.instructions)}</p>` : ''}
                    <p class="mt-1.5 text-[11px] font-semibold text-slate-500">
                        Regimen: ${escapeHtml(formatLabel(pl.insulin_regimen))} · Target: ${pl.target_glucose ?? '—'} mg/dL · Carbs: ${pl.daily_carb_goal ?? '—'}g
                    </p>
                </div>`).join('');
        }

        const h = Number(p.height_cm || 0);
        const w = Number(p.current_weight || 0);
        const bmi = h > 0 && w > 0 ? (w / ((h / 100) * (h / 100))).toFixed(1) : '—';

        document.getElementById('childClinicalMetricsBox').innerHTML = `
            <div class="flex items-center justify-between rounded-xl bg-slate-50 px-3 py-2">
                <span class="font-semibold text-slate-500">Diabetes Type</span>
                <span class="font-extrabold uppercase text-indigo-700">${escapeHtml(p.diabetes_type || '—')}</span>
            </div>
            <div class="flex items-center justify-between rounded-xl bg-slate-50 px-3 py-2">
                <span class="font-semibold text-slate-500">Latest HbA1c</span>
                <span class="font-extrabold text-slate-900">${p.hba1c_latest ?? '—'}%</span>
            </div>
            <div class="flex items-center justify-between rounded-xl bg-slate-50 px-3 py-2">
                <span class="font-semibold text-slate-500">Height</span>
                <span class="font-extrabold text-slate-900">${p.height_cm ? p.height_cm + ' cm' : '—'}</span>
            </div>
            <div class="flex items-center justify-between rounded-xl bg-slate-50 px-3 py-2">
                <span class="font-semibold text-slate-500">Current / Target Weight</span>
                <span class="font-extrabold text-slate-900">${p.current_weight ?? '—'} / ${p.target_weight ?? '—'} kg</span>
            </div>
            <div class="flex items-center justify-between rounded-xl bg-slate-50 px-3 py-2">
                <span class="font-semibold text-slate-500">BMI</span>
                <span class="font-extrabold text-indigo-700">${bmi}</span>
            </div>
            <div class="flex items-center justify-between rounded-xl bg-slate-50 px-3 py-2">
                <span class="font-semibold text-slate-500">Daily Goals</span>
                <span class="font-extrabold text-slate-900">${p.daily_carb_goal ?? '—'}g carbs · ${p.daily_calorie_goal ?? '—'} kcal</span>
            </div>`;
    };

    const renderDailyTimeline = (days) => {
        if (!Array.isArray(days) || !days.length) {
            return '<p class="text-sm text-slate-400">No daily activity recorded yet for this child.</p>';
        }

        return `<div class="space-y-4">${days.map((day) => {
            const s = day.summary || {};
            const eventsHtml = (day.events || []).map((ev) => {
                const timeLabel = formatTime(ev.time) || '--:--';

                if (ev.type === 'glucose') {
                    return `
                        <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-100 bg-slate-50/70 px-3.5 py-2.5 text-xs">
                            <div class="flex items-center gap-3">
                                <span class="w-16 shrink-0 font-mono text-[11px] font-bold text-slate-500">${escapeHtml(timeLabel)}</span>
                                <span class="rounded-md bg-indigo-100 px-2 py-0.5 text-[10px] font-extrabold text-indigo-700">GLUCOSE</span>
                                <div>
                                    <p class="font-extrabold text-slate-800">${ev.reading_value} mg/dL ${statusPill(ev.verification_status)}</p>
                                    <p class="text-[11px] text-slate-500">${escapeHtml(formatLabel(ev.measurement_time))}${ev.notes ? ' · ' + escapeHtml(ev.notes) : ''}</p>
                                </div>
                            </div>
                            <span class="shrink-0 rounded-lg px-2.5 py-1 text-[11px] font-extrabold ${glucoseColorClass(ev.reading_value)}">
                                ${ev.reading_value < 70 ? 'Low' : ev.reading_value > 250 ? 'Critical High' : ev.reading_value > 180 ? 'Elevated' : 'In Range'}
                            </span>
                        </div>`;
                }

                if (ev.type === 'meal') {
                    return `
                        <div class="flex items-center justify-between gap-3 rounded-xl border border-emerald-100 bg-emerald-50/40 px-3.5 py-2.5 text-xs">
                            <div class="flex items-center gap-3">
                                <span class="w-16 shrink-0 font-mono text-[11px] font-bold text-slate-500">${escapeHtml(timeLabel)}</span>
                                <span class="rounded-md bg-emerald-100 px-2 py-0.5 text-[10px] font-extrabold text-emerald-700">MEAL</span>
                                <div>
                                    <p class="font-extrabold text-slate-800">${escapeHtml(ev.food_name)} ${statusPill(ev.verification_status)}</p>
                                    <p class="text-[11px] text-slate-500">${ev.carbs_grams}g carbs · ${ev.sugar_grams}g sugar · ${ev.calories} kcal</p>
                                </div>
                            </div>
                            <span class="shrink-0 rounded-lg bg-white px-2.5 py-1 text-[11px] font-bold capitalize text-emerald-700">${escapeHtml(ev.meal_type || 'meal')}</span>
                        </div>`;
                }

                return `
                    <div class="flex items-center justify-between gap-3 rounded-xl border border-cyan-100 bg-cyan-50/40 px-3.5 py-2.5 text-xs">
                        <div class="flex items-center gap-3">
                            <span class="w-16 shrink-0 font-mono text-[11px] font-bold text-slate-500">${escapeHtml(timeLabel)}</span>
                            <span class="rounded-md bg-cyan-100 px-2 py-0.5 text-[10px] font-extrabold text-cyan-700">INSULIN</span>
                            <div>
                                <p class="font-extrabold text-slate-800">${ev.units} units ${statusPill(ev.verification_status)}</p>
                                ${ev.notes ? `<p class="text-[11px] text-slate-500">${escapeHtml(ev.notes)}</p>` : ''}
                            </div>
                        </div>
                        <span class="shrink-0 rounded-lg bg-white px-2.5 py-1 text-[11px] font-bold capitalize text-cyan-700">${escapeHtml(ev.insulin_type || 'insulin')}</span>
                    </div>`;
            }).join('');

            return `
                <div class="rounded-2xl border border-slate-200/80 bg-white p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                        <p class="text-sm font-extrabold text-slate-900">${escapeHtml(formatDate(day.date))}</p>
                        <div class="flex flex-wrap gap-1.5 text-[11px] font-bold">
                            <span class="rounded-lg bg-indigo-50 px-2.5 py-1 text-indigo-700">Avg: ${s.avg_glucose ?? '—'} mg/dL</span>
                            <span class="rounded-lg bg-emerald-50 px-2.5 py-1 text-emerald-700">Meals: ${s.meals_count ?? 0} (${s.total_carbs ?? 0}g)</span>
                            <span class="rounded-lg bg-cyan-50 px-2.5 py-1 text-cyan-700">Insulin: ${s.total_insulin ?? 0}u</span>
                        </div>
                    </div>
                    <div class="mt-3 space-y-2">${eventsHtml}</div>
                </div>`;
        }).join('')}</div>`;
    };

    const loadLogs = async (type) => {
        if (!activeChild) return;
        activeLogType = type;
        const container = document.getElementById('logsContainer');

        if (type === 'timeline') {
            container.innerHTML = renderDailyTimeline(activeOverview?.daily_timeline || []);
            return;
        }

        container.innerHTML = '<p class="text-xs text-slate-400">Loading logs...</p>';
        try {
            const data = await api(`/api/guardian/dependents/${activeChild.id}/logs?type=${type}`);
            const rows = data.logs?.data || data.logs || [];

            if (!Array.isArray(rows) || !rows.length) {
                container.innerHTML = `<p class="text-sm text-slate-400">No ${escapeHtml(type)} logs recorded yet.</p>`;
                return;
            }

            if (type === 'weight') {
                container.innerHTML = `<div class="divide-y divide-slate-100">${rows.map((w) => `
                    <div class="flex items-center justify-between py-3 text-sm">
                        <p class="font-bold text-slate-800">${w.weight} kg</p>
                        <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-600">${escapeHtml(formatDate(w.logged_date))}</span>
                    </div>`).join('')}</div>`;
                return;
            }

            container.innerHTML = `<div class="divide-y divide-slate-100">${rows.slice(0, 25).map((r) => {
                const badgeCls = type === 'glucose'
                    ? glucoseColorClass(r.reading_value)
                    : 'bg-slate-100 text-slate-600';

                const title = r.food_name
                    ? `${r.food_name} (${r.carbs_grams ?? 0}g carbs · ${r.sugar_grams ?? 0}g sugar · ${r.calories ?? 0} kcal)`
                    : r.reading_value
                        ? `${r.reading_value} mg/dL`
                        : `${r.units ?? 0} units`;

                return `
                    <div class="flex items-center justify-between gap-3 py-3 text-sm">
                        <div>
                            <p class="font-bold text-slate-800">${escapeHtml(title)} ${statusPill(r.verification_status)}</p>
                            <p class="text-xs text-slate-400">${escapeHtml(formatDateTime(r.logged_date, r.logged_time))}${r.notes ? ' · ' + escapeHtml(r.notes) : ''}</p>
                        </div>
                        <span class="shrink-0 rounded-lg px-2.5 py-1 text-xs font-bold ${badgeCls}">
                            ${escapeHtml(formatLabel(r.meal_type || r.measurement_time || r.insulin_type || type))}
                        </span>
                    </div>`;
            }).join('')}</div>`;
        } catch (err) {
            container.innerHTML = `<p class="text-xs text-rose-500">${escapeHtml(err.message)}</p>`;
        }
    };

    const loadXpHistory = async () => {
        if (!activeChild) return;
        const container = document.getElementById('xpHistoryContainer');
        try {
            const data = await api(`/api/guardian/dependents/${activeChild.id}/logs?type=xp`);
            const rows = data.logs?.data || data.logs || [];
            if (!rows.length) {
                container.innerHTML = '<p class="text-xs text-slate-400">No XP activity yet.</p>';
                return;
            }
            container.innerHTML = `<div class="divide-y divide-slate-100">${rows.slice(0, 15).map((tx) => {
                const positive = Number(tx.points) >= 0;
                return `
                    <div class="flex items-center justify-between gap-3 py-2.5">
                        <div>
                            <p class="font-bold text-slate-800">${escapeHtml(tx.message || formatLabel(tx.source_type))}</p>
                            <p class="text-[11px] text-slate-400">${escapeHtml(formatDate(tx.created_at))}</p>
                        </div>
                        <span class="rounded-lg px-2.5 py-1 text-xs font-extrabold ${
                            positive ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700'
                        }">${positive ? '+' : ''}${tx.points} XP</span>
                    </div>`;
            }).join('')}</div>`;
        } catch (err) {
            container.innerHTML = `<p class="text-xs text-rose-500">${escapeHtml(err.message)}</p>`;
        }
    };

    const loadOverview = async () => {
        if (!activeChild) return;
        try {
            const data = await api(`/api/guardian/dependents/${activeChild.id}/overview`);
            activeOverview = data;

            renderDoctorBar(data.active_doctor);
            renderQuickStats(data);
            renderChildAlertsBanner(data);
            renderDoctorPlanTab(data);
            await loadLogs(activeLogType);
            await loadXpHistory();
        } catch (err) {
            showToast(err.message, true);
        }
    };

    const selectChild = async (child) => {
        activeChild = child;
        renderChildren();

        document.getElementById('childEmptyState').classList.add('hidden');
        document.getElementById('workspaceSection').classList.remove('hidden');

        document.getElementById('activeChildName').textContent = child.user?.name || 'Hero';
        const ageGenderParts = [
            child.age ? `${child.age} yrs` : null,
            child.gender ? (child.gender === 'male' ? 'Boy' : 'Girl') : null,
        ].filter(Boolean);
        const ageGenderEl = document.getElementById('activeChildAgeGender');
        ageGenderEl.textContent = ageGenderParts.join(' · ');
        ageGenderEl.classList.toggle('hidden', !ageGenderParts.length);

        document.getElementById('activeChildType').textContent = child.diabetes_type || 'diabetes';
        document.getElementById('activeHeroCode').textContent = child.login_code;
        document.getElementById('activeChildMeta').textContent =
            `Level ${child.gamification?.current_level ?? 1} · ${child.gamification?.total_xp ?? 0} XP`;

        const dailyBox = document.getElementById('dailySummaryResult');
        if (dailyBox) {
            dailyBox.innerHTML = 'Pick a date and click <strong>Generate Daily Report</strong> to review your child\'s full day.';
        }
        document.getElementById('dailySummaryUpgradeBox')?.classList.add('hidden');
        document.getElementById('weeklySummaryResult').textContent =
            'Click "Generate" to analyze the past 7 days of readings and meals.';

        await loadOverview();
    };

    window.selectChildById = (id) => {
        const found = dependents.find((c) => c.id === id);
        if (found) selectChild(found);
    };

    const loadDependents = async () => {
        try {
            const data = await api('/api/guardian/dependents');
            dependents = data.dependents || [];
            alertsEnabled = Boolean(data.alerts_enabled);
            const quota = data.quota || {};

            const maxC = quota.children_limit === null || quota.children_limit === undefined
                ? 'Unlimited'
                : quota.children_limit;
            const planLabel = quota.plan_name || 'Free Tier';

            document.getElementById('quotaText').textContent = `${dependents.length} / ${maxC} slots`;
            document.getElementById('kpiChildren').textContent = `${dependents.length} / ${maxC}`;
            document.getElementById('kpiGuardianPlan').textContent = planLabel;

            renderFamilyAlerts(alertsEnabled, data.family_alerts || []);
            renderChildren();

            if (dependents.length > 0) {
                const keep = activeChild && dependents.find((c) => c.id === activeChild.id);
                await selectChild(keep || dependents[0]);
            } else {
                document.getElementById('workspaceSection').classList.add('hidden');
                document.getElementById('childEmptyState').classList.remove('hidden');
            }

            if (typeof app.loadPendingVerifications === 'function') {
                await app.loadPendingVerifications();
            }
        } catch (err) {
            showToast(err.message, true);
        }
    };

    document.querySelectorAll('.tab-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.tab-btn').forEach((b) => {
                b.className = 'tab-btn rounded-xl px-4 py-2 text-xs font-bold text-slate-600 hover:text-indigo-700';
            });
            btn.className = 'tab-btn rounded-xl bg-white px-4 py-2 text-xs font-extrabold text-indigo-700 shadow-sm';
            document.querySelectorAll('.tab-panel').forEach((p) => p.classList.add('hidden'));
            document.getElementById('tab-' + btn.dataset.tab).classList.remove('hidden');
        });
    });

    document.querySelectorAll('.log-filter').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.log-filter').forEach((b) => {
                b.className = 'log-filter rounded-xl border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-bold text-slate-600';
            });
            btn.className = 'log-filter rounded-xl bg-indigo-600 px-3.5 py-1.5 text-xs font-bold text-white';
            loadLogs(btn.dataset.logtype);
        });
    });

    document.getElementById('deductXpForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!activeChild) return;
        const submitBtn = e.target.querySelector('button[type="submit"]');
        submitBtn.disabled = true;
        try {
            const payload = Object.fromEntries(new FormData(e.target).entries());
            const res = await api(`/api/guardian/dependents/${activeChild.id}/deduct-xp`, {
                method: 'POST',
                body: JSON.stringify({
                    points: Number(payload.points),
                    message: payload.message,
                }),
            });
            e.target.reset();
            showToast(res.message || 'XP updated.');
            await loadDependents();
        } catch (err) {
            showToast(err.message, true);
        } finally {
            submitBtn.disabled = false;
        }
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

    document.getElementById('addChildForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const btn = document.getElementById('saveChildBtn');
        addChildError.classList.add('hidden');
        modalUpgradeBtn.classList.add('hidden');
        btn.disabled = true;
        try {
            const payload = Object.fromEntries(new FormData(e.target).entries());
            Object.keys(payload).forEach((k) => {
                if (payload[k] === '') delete payload[k];
            });
            const res = await api('/api/guardian/dependents', {
                method: 'POST',
                body: JSON.stringify(payload),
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
                       <div class="font-mono text-2xl font-extrabold tracking-widest text-indigo-600 bg-indigo-50 py-2.5 rounded-xl">${escapeHtml(res.login_code)}</div>`,
                icon: 'success',
                confirmButtonColor: '#4f46e5',
            });
            await loadDependents();
        } catch (err) {
            showToast(err.message, true);
        }
    };

    app.clearAiMeal = () => {
        pendingAiAnalysis = null;
        pendingAiMeta = null;
        document.getElementById('aiMealResult').classList.add('hidden');
    };

    app.confirmAiMeal = async (btnEl) => {
        if (!activeChild || !pendingAiAnalysis) return;
        const a = pendingAiAnalysis;
        const meta = pendingAiMeta || {};
        if (btnEl) {
            btnEl.disabled = true;
            btnEl.textContent = 'Saving...';
        }
        try {
            await api('/api/ai/confirm-meal', {
                method: 'POST',
                body: JSON.stringify({
                    patient_id: activeChild.id,
                    meal_type: meta.meal_type || 'lunch',
                    food_name: a.food_name,
                    calories: a.calories ?? 0,
                    carbs_grams: a.carbs_grams ?? 0,
                    sugar_grams: a.sugar_grams ?? 0,
                    glycemic_index: a.glycemic_index ?? null,
                    input_source: meta.input_source || 'text',
                    image_url: meta.image_url || null,
                    ai_advice: a.ai_advice || null,
                }),
            });
            app.clearAiMeal();
            document.getElementById('aiMealForm').reset();
            showToast('Meal confirmed and logged!');
            await loadDependents();
        } catch (err) {
            showToast(err.message, true);
            if (btnEl) {
                btnEl.disabled = false;
                btnEl.textContent = 'Confirm & Log Meal';
            }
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
            fd.append('auto_save', '0');

            const res = await api('/api/ai/analyze-meal', {
                method: 'POST',
                body: fd,
            });
            const a = res.analysis || {};
            pendingAiAnalysis = a;
            pendingAiMeta = res.meal_meta || {
                meal_type: fd.get('meal_type'),
                input_source: fd.get('image')?.size ? 'image' : 'text',
            };

            const badgeColor = a.safety_badge === 'red'
                ? 'bg-rose-500'
                : a.safety_badge === 'yellow'
                    ? 'bg-amber-500'
                    : 'bg-emerald-500';

            box.innerHTML = `
                <div class="flex items-center justify-between gap-2">
                    <p class="font-extrabold text-indigo-700">${escapeHtml(a.food_name || 'Analyzed Meal')}</p>
                    <span class="rounded-full px-2.5 py-0.5 text-[10px] font-extrabold uppercase text-white ${badgeColor}">${escapeHtml(a.safety_badge || 'green')}</span>
                </div>
                <p class="mt-1.5">Calories: <strong>${a.calories ?? 0}</strong> · Carbs: <strong>${a.carbs_grams ?? 0}g</strong> · Sugar: <strong>${a.sugar_grams ?? 0}g</strong></p>
                <p class="mt-2">${escapeHtml(a.ai_advice || '')}</p>
                <div class="mt-3 flex gap-2">
                    <button type="button" onclick="GuardianApp.confirmAiMeal(this)"
                        class="flex-1 rounded-xl bg-emerald-600 px-3 py-2 text-xs font-extrabold text-white hover:bg-emerald-700">
                        Confirm &amp; Log Meal
                    </button>
                    <button type="button" onclick="GuardianApp.clearAiMeal()"
                        class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-600 hover:bg-slate-50">
                        Just Checking
                    </button>
                </div>`;
            box.classList.remove('hidden');
        } catch (err) {
            showToast(err.message, true);
        } finally {
            btn.disabled = false;
            btn.textContent = 'Check Meal with AI';
        }
    });

    document.getElementById('dailySummaryBtn')?.addEventListener('click', async () => {
        if (!activeChild) return;

        const btn = document.getElementById('dailySummaryBtn');
        const box = document.getElementById('dailySummaryResult');
        const upgradeBox = document.getElementById('dailySummaryUpgradeBox');
        const upgradeText = document.getElementById('dailySummaryUpgradeText');
        const date = document.getElementById('dailySummaryDate')?.value || '';

        upgradeBox?.classList.add('hidden');
        btn.disabled = true;
        btn.textContent = 'Generating...';
        box.innerHTML = '<p class="text-xs font-semibold text-slate-500">Analyzing today\'s glucose checks, meals, insulin doses, and alerts...</p>';

        try {
            const qs = new URLSearchParams({ date }).toString();
            const res = await api(`/api/ai/guardian/dependents/${activeChild.id}/daily-summary?${qs}`);

            const m = res.metrics || {};
            const report = res.report || {};
            const alerts = Array.isArray(res.alerts) ? res.alerts : [];

            const statusBadge = report.overall_status === 'attention'
                ? { text: 'Needs Attention', cls: 'bg-rose-100 text-rose-700' }
                : report.overall_status === 'watch'
                    ? { text: 'Keep Watching', cls: 'bg-amber-100 text-amber-800' }
                    : { text: 'Great Day', cls: 'bg-emerald-100 text-emerald-700' };

            const alertStyle = (severity) => {
                if (severity === 'critical') return 'border-rose-200 bg-rose-50 text-rose-800';
                if (severity === 'warning') return 'border-amber-200 bg-amber-50 text-amber-900';
                if (severity === 'positive') return 'border-emerald-200 bg-emerald-50 text-emerald-800';
                return 'border-indigo-200 bg-indigo-50 text-indigo-800';
            };

            const alertsHtml = alerts.length
                ? `<div class="space-y-2">
                    ${alerts.map((al) => `
                        <div class="rounded-2xl border p-3 ${alertStyle(al.severity)}">
                            <p class="text-xs font-extrabold">${escapeHtml(al.title)}</p>
                            <p class="mt-0.5 text-xs font-medium">${escapeHtml(al.message)}</p>
                        </div>`).join('')}
                   </div>`
                : '';

            const renderBulletSection = (title, items, accent) => {
                if (!Array.isArray(items) || !items.length) return '';
                return `
                    <div class="rounded-2xl border border-slate-200/80 bg-white p-4">
                        <p class="text-xs font-extrabold ${accent}">${title}</p>
                        <ul class="mt-2 list-disc space-y-1 pl-4 text-xs text-slate-700">
                            ${items.map((item) => `<li>${escapeHtml(item)}</li>`).join('')}
                        </ul>
                    </div>`;
            };

            box.innerHTML = `
                <div class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <p class="text-sm font-extrabold text-slate-900">${escapeHtml(report.headline || res.child_name || 'Daily Summary')}</p>
                            <p class="text-[11px] font-semibold text-slate-500">${escapeHtml(formatDate(res.date || date))}</p>
                        </div>
                        <span class="rounded-full px-3 py-1 text-[11px] font-extrabold ${statusBadge.cls}">${statusBadge.text}</span>
                    </div>

                    <div class="grid gap-2.5 sm:grid-cols-4">
                        <div class="rounded-2xl bg-white p-3 text-center">
                            <p class="text-[11px] font-bold text-slate-500">Avg Glucose</p>
                            <p class="mt-0.5 text-sm font-extrabold text-indigo-700">${m.glucose_avg ?? '—'} <span class="text-[10px] font-semibold text-slate-400">mg/dL</span></p>
                        </div>
                        <div class="rounded-2xl bg-white p-3 text-center">
                            <p class="text-[11px] font-bold text-slate-500">Meals / Carbs</p>
                            <p class="mt-0.5 text-sm font-extrabold text-slate-900">${m.meals_count ?? 0} · ${m.total_carbs ?? 0}g</p>
                        </div>
                        <div class="rounded-2xl bg-white p-3 text-center">
                            <p class="text-[11px] font-bold text-slate-500">Insulin</p>
                            <p class="mt-0.5 text-sm font-extrabold text-cyan-700">${m.insulin_count ?? 0} · ${m.total_insulin_units ?? 0}u</p>
                        </div>
                        <div class="rounded-2xl bg-white p-3 text-center">
                            <p class="text-[11px] font-bold text-slate-500">XP Today</p>
                            <p class="mt-0.5 text-sm font-extrabold text-amber-600">+${m.xp_earned_today ?? 0} XP</p>
                        </div>
                    </div>

                    ${alertsHtml}

                    ${report.day_recap ? `
                        <div class="rounded-2xl border border-indigo-100 bg-white p-4">
                            <p class="text-xs font-extrabold text-indigo-700">Day Recap</p>
                            <p class="mt-1 text-xs leading-relaxed text-slate-700">${escapeHtml(report.day_recap)}</p>
                        </div>` : ''}

                    <div class="grid gap-3 md:grid-cols-3">
                        ${renderBulletSection('Highlights', report.highlights, 'text-emerald-700')}
                        ${renderBulletSection('Alerts Explained', report.alerts_explained, 'text-amber-700')}
                        ${renderBulletSection('Tips for Tomorrow', report.tomorrow_tips, 'text-indigo-700')}
                    </div>
                </div>`;
        } catch (err) {
            if (err.status === 403 && err.data?.upgrade_required) {
                if (upgradeText) upgradeText.textContent = err.message;
                upgradeBox?.classList.remove('hidden');
                box.innerHTML = '<p class="text-xs font-semibold text-slate-500">This feature is unlocked with the Family Care plan.</p>';
            } else {
                box.innerHTML = `<p class="text-xs font-bold text-rose-600">${escapeHtml(err.message)}</p>`;
                showToast(err.message, true);
            }
        } finally {
            btn.disabled = false;
            btn.textContent = 'Generate Daily Report';
        }
    });

    document.getElementById('weeklySummaryBtn').onclick = async () => {
        if (!activeChild) return;
        const btn = document.getElementById('weeklySummaryBtn');
        const box = document.getElementById('weeklySummaryResult');
        btn.disabled = true;
        box.textContent = 'Generating AI weekly summary...';
        try {
            const res = await api(`/api/ai/guardian/dependents/${activeChild.id}/weekly-summary`);
            const data = res.summary && typeof res.summary === 'object' ? res.summary : res;

            if (typeof res.summary === 'string') {
                box.textContent = res.summary;
                return;
            }

            const renderList = (title, items) => {
                if (!Array.isArray(items) || !items.length) return '';
                return `<p class="mt-3 font-extrabold text-slate-800">${title}</p>
                    <ul class="mt-1 list-disc space-y-1 pl-4">${items.map((i) => `<li>${escapeHtml(i)}</li>`).join('')}</ul>`;
            };

            box.innerHTML = `
                <p class="font-semibold text-slate-800">${escapeHtml(data.summary || '')}</p>
                ${renderList('Highlights', data.highlights)}
                ${renderList('Watch Outs', data.watch_outs)}
                ${renderList('Actionable Tips', data.actionable_tips)}`;
        } catch (err) {
            if (err.status === 403 && err.data?.upgrade_required) {
                box.innerHTML = `
                    <p class="font-bold text-amber-800">${escapeHtml(err.message)}</p>
                    <a href="${urls.plans}" class="mt-3 inline-block rounded-xl bg-indigo-600 px-3.5 py-2 text-xs font-extrabold text-white hover:bg-indigo-700">Upgrade to Family Care →</a>`;
            } else {
                box.textContent = err.message;
            }
        } finally {
            btn.disabled = false;
        }
    };

    app.hooks.afterVerification = loadDependents;

    loadDependents();
})();