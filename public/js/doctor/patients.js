(function () {
    const app = window.DoctorApp;
    if (!app) return;

    const { api, showToast, escapeHtml, formatDate, formatTime, formatDateTime, loadDoctorContext, urls } = app;

    const params = new URLSearchParams(window.location.search);
    if (params.get('stripe_session_id') || params.get('stripe_canceled')) {
        window.location.replace(urls.plans + window.location.search);
        return;
    }

    let patients = [];
    let activePatient = null;
    let activePatientDetails = null;
    let activeLogType = 'timeline';
    let radarEnabled = false;

    const formatMeasurementLabel = (raw) => String(raw || 'reading')
        .replace(/_/g, ' ')
        .replace(/\b\w/g, (c) => c.toUpperCase());

    const glucoseColorClass = (val) => {
        const num = Number(val);
        if (num < 70 || num > 250) return 'bg-rose-100 text-rose-700';
        if (num > 180) return 'bg-amber-100 text-amber-800';
        return 'bg-emerald-100 text-emerald-700';
    };

    const renderRadar = (enabled, alerts) => {
        const radarSec = document.getElementById('radarSection');
        const lockedSec = document.getElementById('radarLockedSection');
        const kpiAlerts = document.getElementById('kpiAlerts');

        if (!enabled) {
            radarSec.classList.add('hidden');
            lockedSec.classList.remove('hidden');
            kpiAlerts.textContent = 'Locked';
            return;
        }

        lockedSec.classList.add('hidden');
        const list = Array.isArray(alerts) ? alerts : [];
        kpiAlerts.textContent = String(list.length);

        if (!list.length) {
            radarSec.classList.add('hidden');
            return;
        }

        radarSec.classList.remove('hidden');
        document.getElementById('radarList').innerHTML = list.map((a) => {
            const isCritical = a.severity === 'critical';
            const when = a.logged_date ? formatDateTime(a.logged_date, a.logged_time) : '';
            return `
                <button type="button" onclick="selectPatientById(${a.patient_id})"
                    class="flex items-start justify-between gap-3 rounded-2xl border bg-white px-4 py-3 text-left transition ${
                        isCritical ? 'border-rose-200 hover:bg-rose-50' : 'border-amber-200 hover:bg-amber-50'
                    }">
                    <div>
                        <p class="text-xs font-extrabold text-slate-900">${escapeHtml(a.patient_name)}</p>
                        <p class="mt-0.5 text-[11px] font-bold ${isCritical ? 'text-rose-700' : 'text-amber-700'}">${escapeHtml(a.title)}</p>
                        <p class="mt-0.5 text-[11px] text-slate-500">${escapeHtml(a.detail)}${when ? ' · ' + escapeHtml(when) : ''}</p>
                    </div>
                    <span class="shrink-0 rounded-lg px-2 py-0.5 text-[10px] font-extrabold uppercase ${
                        isCritical ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-800'
                    }">${escapeHtml(a.severity)}</span>
                </button>`;
        }).join('');
    };

    const renderPatients = (items) => {
        const list = document.getElementById('patientsList');
        const pill = document.getElementById('patientsCountPill');
        if (pill) pill.textContent = String(items.length);

        if (!items.length) {
            list.innerHTML = `<div class="rounded-2xl border border-dashed border-slate-200 p-5 text-center text-xs text-slate-400">
                No active pediatric patients yet.
            </div>`;
            return;
        }

        list.innerHTML = items.map((p) => {
            const isSelected = activePatient && activePatient.id === p.id;
            const latestG = p.latest_glucose?.reading_value ?? p.glucose_logs?.[0]?.reading_value;
            const isCritical = radarEnabled && latestG && (latestG < 70 || latestG > 250);
            const parentName = p.guardian?.name || '';

            return `
                <button type="button" onclick="selectPatientById(${p.id})"
                    class="flex w-full items-center justify-between gap-2 rounded-2xl border p-3.5 text-left transition ${
                        isSelected
                            ? 'border-indigo-500 bg-indigo-50/80 ring-2 ring-indigo-200'
                            : 'border-slate-200/80 bg-white hover:border-indigo-300 hover:bg-slate-50/60'
                    }">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-extrabold text-slate-900">${escapeHtml(p.user?.name || 'Patient')}</p>
                        <p class="mt-0.5 truncate text-[11px] font-semibold text-slate-500">
                            <span class="font-bold uppercase text-indigo-600">${escapeHtml(p.diabetes_type || 'diabetes')}</span>
                            ${p.age ? ` · ${p.age} yrs` : ''}
                            ${parentName ? ` · ${escapeHtml(parentName)}` : ''}
                        </p>
                    </div>
                    <div class="shrink-0 text-right">
                        <span class="rounded-lg px-2 py-0.5 text-[11px] font-extrabold ${
                            isCritical ? 'bg-rose-100 text-rose-700' : 'bg-slate-100 text-slate-600'
                        }">${latestG ? latestG + ' mg/dL' : 'No log'}</span>
                        <p class="mt-1 text-[10px] font-semibold text-slate-400">HbA1c ${p.hba1c_latest ?? '—'}%</p>
                    </div>
                </button>`;
        }).join('');
    };

    const renderPatientAlertsBanner = () => {
        const banner = document.getElementById('patientAlertsBanner');
        const enabled = Boolean(activePatientDetails?.radar_enabled);
        const alerts = activePatientDetails?.patient_alerts || [];

        if (!enabled || !alerts.length) {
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

    const renderGuardianBarAndStats = (full) => {
        const g = full.guardian || {};
        const phone = g.phone_number || '';
        const emergency = full.emergency_contact || '';
        const relation = full.guardian_relationship || 'Parent';

        document.getElementById('activeGuardianBar').innerHTML = `
            <div class="flex flex-wrap items-center gap-x-5 gap-y-1.5">
                <div class="flex items-center gap-1.5">
                    <span class="font-bold text-slate-400">Guardian:</span>
                    <span class="font-extrabold text-slate-800">${escapeHtml(g.name || 'Not linked')}</span>
                    <span class="rounded-md bg-slate-200/70 px-1.5 py-0.5 text-[10px] font-bold text-slate-600">${escapeHtml(relation)}</span>
                </div>
                <div class="flex items-center gap-1.5">
                    <span class="font-bold text-slate-400">Phone:</span>
                    ${phone
                        ? `<a href="tel:${escapeHtml(phone)}" class="font-extrabold text-indigo-700 hover:underline">${escapeHtml(phone)}</a>`
                        : '<span class="font-semibold text-slate-400">—</span>'}
                </div>
                ${emergency ? `
                    <div class="flex items-center gap-1.5">
                        <span class="font-bold text-slate-400">Emergency:</span>
                        <a href="tel:${escapeHtml(emergency)}" class="font-extrabold text-rose-600 hover:underline">${escapeHtml(emergency)}</a>
                    </div>` : ''}
            </div>
            ${phone
                ? `<a href="tel:${escapeHtml(phone)}" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-[11px] font-extrabold text-white transition hover:bg-indigo-700">Call Parent</a>`
                : ''}`;

        const h = Number(full.height_cm || 0);
        const w = Number(full.current_weight || 0);
        const bmi = h > 0 && w > 0 ? (w / ((h / 100) * (h / 100))).toFixed(1) : '—';

        document.getElementById('quickStatsStrip').innerHTML = `
            <div class="rounded-2xl bg-slate-50 px-3.5 py-3">
                <p class="text-[10px] font-bold uppercase text-slate-400">Latest HbA1c</p>
                <p class="mt-0.5 text-base font-extrabold text-slate-900">${full.hba1c_latest ?? '—'}%</p>
            </div>
            <div class="rounded-2xl bg-slate-50 px-3.5 py-3">
                <p class="text-[10px] font-bold uppercase text-slate-400">Target Glucose</p>
                <p class="mt-0.5 text-base font-extrabold text-indigo-700">${full.target_glucose ?? '—'} <span class="text-[10px] font-semibold text-slate-400">mg/dL</span></p>
            </div>
            <div class="rounded-2xl bg-slate-50 px-3.5 py-3">
                <p class="text-[10px] font-bold uppercase text-slate-400">Growth &amp; BMI</p>
                <p class="mt-0.5 text-xs font-extrabold text-slate-800">${full.height_cm ?? '—'} cm · ${full.current_weight ?? '—'} kg</p>
                <p class="text-[10px] font-bold text-slate-400">BMI: ${bmi}</p>
            </div>
            <div class="rounded-2xl bg-slate-50 px-3.5 py-3">
                <p class="text-[10px] font-bold uppercase text-slate-400">Daily Goals</p>
                <p class="mt-0.5 text-xs font-extrabold text-slate-800">${full.daily_carb_goal ?? '—'}g carbs</p>
                <p class="text-[10px] font-bold text-slate-400">${full.daily_calorie_goal ?? '—'} kcal</p>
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
                                    <p class="font-extrabold text-slate-800">${ev.reading_value} mg/dL</p>
                                    <p class="text-[11px] text-slate-500">${escapeHtml(formatMeasurementLabel(ev.measurement_time))}${ev.notes ? ' · ' + escapeHtml(ev.notes) : ''}</p>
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
                                    <p class="font-extrabold text-slate-800">${escapeHtml(ev.food_name)}</p>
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
                                <p class="font-extrabold text-slate-800">${ev.units} units</p>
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

    const renderPatientLogs = (type) => {
        activeLogType = type;
        const container = document.getElementById('docLogsContainer');
        if (!activePatientDetails) {
            container.innerHTML = '<p class="text-xs text-slate-400">Select a patient first.</p>';
            return;
        }

        if (type === 'timeline') {
            container.innerHTML = renderDailyTimeline(activePatientDetails.daily_timeline || []);
            return;
        }

        const logsObj = activePatientDetails.logs || {};
        const rows = type === 'glucose'
            ? (logsObj.glucose || [])
            : type === 'meals'
                ? (logsObj.meals || [])
                : type === 'insulin'
                    ? (logsObj.insulin || [])
                    : (logsObj.weight || []);

        if (!rows.length) {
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

        container.innerHTML = `<div class="divide-y divide-slate-100">${rows.slice(0, 30).map((r) => {
            const badgeClass = type === 'glucose'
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
                        <p class="font-bold text-slate-800">${escapeHtml(title)}</p>
                        <p class="text-xs text-slate-400">${escapeHtml(formatDateTime(r.logged_date, r.logged_time))}${r.notes ? ' · ' + escapeHtml(r.notes) : ''}</p>
                    </div>
                    <span class="shrink-0 rounded-lg px-2.5 py-1 text-xs font-bold ${badgeClass}">
                        ${escapeHtml(formatMeasurementLabel(r.meal_type || r.measurement_time || r.insulin_type || type))}
                    </span>
                </div>`;
        }).join('')}</div>`;
    };

    const renderClinicalProfile = (full, weightLogs) => {
        const form = document.getElementById('clinicalProfileForm');
        form.diabetes_type.value = full.diabetes_type || 'type1';
        form.hba1c_latest.value = full.hba1c_latest ?? '';
        form.height_cm.value = full.height_cm ?? '';
        form.current_weight.value = full.current_weight ?? '';
        form.target_weight.value = full.target_weight ?? '';

        const g = full.guardian || {};
        document.getElementById('guardianDetailsBox').innerHTML = `
            <div class="flex items-center justify-between rounded-xl bg-slate-50 px-3 py-2">
                <span class="font-semibold text-slate-500">Child DOB</span>
                <span class="font-extrabold text-slate-800">${escapeHtml(formatDate(full.date_of_birth))}${full.age ? ` (${full.age} yrs)` : ''}</span>
            </div>
            <div class="flex items-center justify-between rounded-xl bg-slate-50 px-3 py-2">
                <span class="font-semibold text-slate-500">Gender</span>
                <span class="font-extrabold capitalize text-slate-800">${escapeHtml(full.gender || '—')}</span>
            </div>
            <div class="flex items-center justify-between rounded-xl bg-slate-50 px-3 py-2">
                <span class="font-semibold text-slate-500">Guardian Name</span>
                <span class="font-extrabold text-slate-800">${escapeHtml(g.name || '—')} (${escapeHtml(full.guardian_relationship || 'Parent')})</span>
            </div>
            <div class="flex items-center justify-between rounded-xl bg-slate-50 px-3 py-2">
                <span class="font-semibold text-slate-500">Guardian Phone</span>
                ${g.phone_number
                    ? `<a href="tel:${escapeHtml(g.phone_number)}" class="font-extrabold text-indigo-700 hover:underline">${escapeHtml(g.phone_number)}</a>`
                    : '<span class="font-bold text-slate-400">—</span>'}
            </div>
            <div class="flex items-center justify-between rounded-xl bg-slate-50 px-3 py-2">
                <span class="font-semibold text-slate-500">Guardian Email</span>
                <span class="truncate pl-2 font-bold text-slate-700">${escapeHtml(g.email || '—')}</span>
            </div>
            <div class="flex items-center justify-between rounded-xl bg-rose-50/70 px-3 py-2">
                <span class="font-semibold text-rose-700">Emergency Contact</span>
                ${full.emergency_contact
                    ? `<a href="tel:${escapeHtml(full.emergency_contact)}" class="font-extrabold text-rose-700 hover:underline">${escapeHtml(full.emergency_contact)}</a>`
                    : '<span class="font-bold text-slate-400">—</span>'}
            </div>`;

        const weightBox = document.getElementById('clinicalWeightList');
        if (!Array.isArray(weightLogs) || !weightLogs.length) {
            weightBox.innerHTML = '<p class="text-xs text-slate-400">No weight records yet. Save a weight on the left to start tracking.</p>';
            return;
        }
        weightBox.innerHTML = weightLogs.slice(0, 6).map((item) => `
            <div class="flex items-center justify-between rounded-xl bg-slate-50 px-3 py-2">
                <span class="font-extrabold text-slate-800">${item.weight} kg</span>
                <span class="text-[11px] font-semibold text-slate-500">${escapeHtml(formatDate(item.logged_date))}</span>
            </div>`).join('');
    };

    const renderTreatmentPlans = () => {
        const box = document.getElementById('plansHistory');
        const p = activePatientDetails?.patient || {};
        const plans = p.treatment_plans || [];

        if (!plans.length) {
            box.innerHTML = '<p class="text-xs text-slate-400">No treatment plans saved yet.</p>';
            return;
        }
        box.innerHTML = plans.map((pl) => `
            <div class="rounded-2xl border p-4 ${pl.is_active ? 'border-indigo-300 bg-indigo-50/50' : 'border-slate-100 bg-slate-50'}">
                <div class="flex items-center justify-between gap-2">
                    <p class="font-extrabold text-slate-900">${escapeHtml(pl.title)}</p>
                    ${pl.is_active ? '<span class="rounded-full bg-indigo-600 px-2.5 py-0.5 text-[10px] font-bold text-white">Active</span>' : ''}
                </div>
                <p class="mt-1 text-slate-600">${escapeHtml(pl.instructions || '')}</p>
                <p class="mt-2 text-[11px] font-bold text-slate-500">
                    Regimen: ${escapeHtml(pl.insulin_regimen)} · ICR: ${pl.insulin_carb_ratio ?? '—'} · ISF: ${pl.insulin_sensitivity_factor ?? '—'} · Basal: ${pl.basal_dose_units ?? '—'}u
                </p>
                <p class="mt-1 text-[11px] font-semibold text-slate-500">
                    Target: ${pl.target_glucose ?? '—'} mg/dL · Carbs: ${pl.daily_carb_goal ?? '—'}g · Calories: ${pl.daily_calorie_goal ?? '—'} kcal
                </p>
            </div>`).join('');
    };

    const selectPatient = async (p) => {
        activePatient = p;
        renderPatients(patients);
        document.getElementById('patientEmptyState').classList.add('hidden');
        document.getElementById('patientWorkspace').classList.remove('hidden');
        document.getElementById('aiBriefBox').textContent =
            'Click "Generate Clinical Brief" to analyze this child\'s recent clinical records.';

        try {
            const data = await api(`/api/doctor/patients/${p.id}`);
            activePatientDetails = data;
            const full = data.patient || {};

            document.getElementById('activePatientName').textContent = full.user?.name || p.user?.name || 'Child';
            const ageGenderParts = [
                full.age ? `${full.age} yrs` : null,
                full.gender ? (full.gender === 'male' ? 'Boy' : 'Girl') : null,
            ].filter(Boolean);
            const ageGenderEl = document.getElementById('activePatientAgeGender');
            ageGenderEl.textContent = ageGenderParts.join(' · ');
            ageGenderEl.classList.toggle('hidden', !ageGenderParts.length);

            document.getElementById('activePatientType').textContent = full.diabetes_type || 'diabetes';
            document.getElementById('activePatientRegimen').textContent = (full.insulin_regimen || 'none').replace('_', ' ');

            const basalInfo = full.basal_dose_units
                ? `Basal: ${full.basal_dose_units}u${full.basal_time ? ' at ' + formatTime(full.basal_time) : ''}`
                : 'No basal dose set';
            document.getElementById('activePatientMeta').textContent =
                `ICR: ${full.insulin_carb_ratio ?? '—'} · ISF: ${full.insulin_sensitivity_factor ?? '—'} · ${basalInfo}`;

            const form = document.getElementById('treatmentPlanForm');
            form.title.value = full.active_treatment_plan?.title || '';
            form.instructions.value = full.active_treatment_plan?.instructions || '';
            form.insulin_regimen.value = full.insulin_regimen || 'basal_bolus';
            form.insulin_timing.value = full.insulin_timing || 'before_meal';
            form.insulin_carb_ratio.value = full.insulin_carb_ratio ?? '';
            form.insulin_sensitivity_factor.value = full.insulin_sensitivity_factor ?? '';
            form.target_glucose.value = full.target_glucose ?? 110;
            form.basal_dose_units.value = full.basal_dose_units ?? '';
            form.basal_time.value = full.basal_time ? full.basal_time.slice(0, 5) : '21:00';
            form.daily_carb_goal.value = full.daily_carb_goal ?? '';
            form.daily_calorie_goal.value = full.daily_calorie_goal ?? '';

            renderGuardianBarAndStats(full);
            renderPatientAlertsBanner();
            renderClinicalProfile(full, data.logs?.weight || []);
            renderPatientLogs(activeLogType);
            renderTreatmentPlans();
        } catch (err) {
            showToast(err.message, true);
        }
    };

    window.selectPatientById = (id) => {
        const found = patients.find((p) => p.id === id);
        if (found) selectPatient(found);
    };

    const loadPatients = async () => {
        const list = document.getElementById('patientsList');
        try {
            const data = await api('/api/doctor/patients');
            patients = data.patients || [];
            radarEnabled = Boolean(data.radar_enabled);
            document.getElementById('kpiPatients').textContent = String(patients.length);
            renderPatients(patients);
            renderRadar(radarEnabled, data.critical_alerts || []);

            if (patients.length > 0) {
                const keep = activePatient && patients.find((p) => p.id === activePatient.id);
                await selectPatient(keep || patients[0]);
            } else {
                document.getElementById('patientWorkspace').classList.add('hidden');
                document.getElementById('patientEmptyState').classList.remove('hidden');
            }
        } catch (err) {
            list.innerHTML = `<div class="rounded-2xl bg-rose-50 p-4 text-xs font-bold text-rose-600">${escapeHtml(err.message)}</div>`;
        }
    };

    document.getElementById('patientSearch').addEventListener('input', (e) => {
        const q = e.target.value.toLowerCase();
        renderPatients(patients.filter((p) =>
            (p.user?.name || '').toLowerCase().includes(q) ||
            (p.guardian?.name || '').toLowerCase().includes(q)
        ));
    });

    document.querySelectorAll('.doc-log-filter').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.doc-log-filter').forEach((b) => {
                b.className = 'doc-log-filter rounded-xl border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-bold text-slate-600';
            });
            btn.className = 'doc-log-filter rounded-xl bg-indigo-600 px-3.5 py-1.5 text-xs font-bold text-white';
            renderPatientLogs(btn.dataset.logtype);
        });
    });

    document.querySelectorAll('.doc-tab-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.doc-tab-btn').forEach((b) => {
                b.className = 'doc-tab-btn rounded-xl px-4 py-2 text-xs font-bold text-slate-600 hover:text-indigo-700';
            });
            btn.className = 'doc-tab-btn rounded-xl bg-white px-4 py-2 text-xs font-extrabold text-indigo-700 shadow-sm';
            document.querySelectorAll('.doc-tab-panel').forEach((p) => p.classList.add('hidden'));
            document.getElementById('doc-tab-' + btn.dataset.tab).classList.remove('hidden');
        });
    });

    document.getElementById('clinicalProfileForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!activePatient) return;
        const btn = document.getElementById('saveClinicalBtn');
        btn.disabled = true;
        try {
            const payload = Object.fromEntries(new FormData(e.target).entries());
            Object.keys(payload).forEach((k) => {
                if (payload[k] === '') payload[k] = null;
            });
            await api(`/api/doctor/patients/${activePatient.id}/clinical-profile`, {
                method: 'PUT',
                body: JSON.stringify(payload),
            });
            showToast('Clinical profile updated!');
            await loadPatients();
        } catch (err) {
            showToast(err.message, true);
        } finally {
            btn.disabled = false;
        }
    });

    document.getElementById('treatmentPlanForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!activePatient) return;
        const btn = document.getElementById('savePlanBtn');
        btn.disabled = true;
        try {
            const payload = Object.fromEntries(new FormData(e.target).entries());
            Object.keys(payload).forEach((k) => { if (payload[k] === '') delete payload[k]; });
            await api(`/api/doctor/patients/${activePatient.id}/treatment-plans`, {
                method: 'POST',
                body: JSON.stringify(payload),
            });
            showToast('Treatment plan saved & synced to patient!');
            await loadPatients();
        } catch (err) {
            showToast(err.message, true);
        } finally {
            btn.disabled = false;
        }
    });

    document.getElementById('endCareBtn').onclick = async () => {
        if (!activePatient) return;
        const result = await Swal.fire({
            title: 'End care for this patient?',
            text: 'You will no longer see this child in your active roster unless they subscribe again.',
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

    const fetchAiBrief = async () => {
        if (!activePatient) return;
        const box = document.getElementById('aiBriefBox');
        box.textContent = 'Generating AI pediatric clinical brief...';
        try {
            const res = await api(`/api/ai/doctor/patients/${activePatient.id}/brief`);
            const data = res.brief && typeof res.brief === 'object' ? res.brief : res;
            if (typeof res.brief === 'string') {
                box.textContent = res.brief;
                return;
            }
            box.textContent = [
                data.summary || '',
                Array.isArray(data.trends) && data.trends.length ? '\nTrends:\n- ' + data.trends.join('\n- ') : '',
                Array.isArray(data.risk_flags) && data.risk_flags.length ? '\nRisk Flags:\n- ' + data.risk_flags.join('\n- ') : '',
                Array.isArray(data.suggested_discussion_points) && data.suggested_discussion_points.length ? '\nDiscussion Points:\n- ' + data.suggested_discussion_points.join('\n- ') : '',
            ].filter(Boolean).join('\n');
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

    const init = async () => {
        const ctx = await loadDoctorContext();
        document.getElementById('kpiPlan').textContent = ctx.quota?.plan_name || 'Starter';
        document.getElementById('kpiPendingRequests').textContent = String(ctx.pendingRequestsCount ?? 0);

        if (!ctx.approved) {
            document.getElementById('kpiPatients').textContent = '0';
            document.getElementById('patientsList').innerHTML =
                '<div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs font-bold text-amber-800">Patients unlock once Admin approves your license.</div>';
            return;
        }

        await loadPatients();
    };

    init();
})();