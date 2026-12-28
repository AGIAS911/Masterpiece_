(function () {
    const app = window.DoctorApp;
    if (!app) return;

    const { api, showToast, escapeHtml, loadDoctorContext, urls } = app;

    const params = new URLSearchParams(window.location.search);
    if (params.get('stripe_session_id') || params.get('stripe_canceled')) {
        window.location.replace(urls.profile + window.location.search);
        return;
    }

    let patients = [];
    let activePatient = null;
    let activePatientDetails = null;
    let activeLogType = 'glucose';

    const renderRadar = (source) => {
        const alerts = (source || [])
            .map((item) => {
                const reading = item.reading_value ?? item.latest_glucose?.reading_value ?? item.glucose_logs?.[0]?.reading_value;
                return {
                    patient_id: item.patient_id || item.id,
                    patient_name: item.patient_name || item.user?.name || 'Patient',
                    reading_value: reading,
                    logged_date: item.logged_date || item.latest_glucose?.logged_date || '',
                    logged_time: item.logged_time || item.latest_glucose?.logged_time || '',
                };
            })
            .filter((a) => a.reading_value && (a.reading_value < 70 || a.reading_value > 250));

        document.getElementById('kpiAlerts').textContent = String(alerts.length);
        const sec = document.getElementById('radarSection');
        if (!alerts.length) {
            sec.classList.add('hidden');
            return;
        }
        sec.classList.remove('hidden');
        document.getElementById('radarList').innerHTML = alerts.map((a) => `
            <button type="button" onclick="selectPatientById(${a.patient_id})"
                class="flex items-center justify-between rounded-2xl border border-rose-200 bg-white px-4 py-3 text-left transition hover:bg-rose-50">
                <div>
                    <p class="text-xs font-extrabold text-slate-900">${escapeHtml(a.patient_name)}</p>
                    <p class="text-[11px] text-slate-500">${escapeHtml(a.logged_date)} ${escapeHtml(a.logged_time)}</p>
                </div>
                <span class="rounded-lg bg-rose-100 px-2.5 py-1 text-xs font-extrabold text-rose-700">${a.reading_value} mg/dL</span>
            </button>`).join('');
    };

    const renderPatients = (items) => {
        const list = document.getElementById('patientsList');
        if (!items.length) {
            list.innerHTML = `<div class="col-span-full rounded-2xl border border-dashed border-slate-300 p-6 text-center text-sm text-slate-500">
                No active pediatric patients yet. Approve a parent's care request to start following their child.
            </div>`;
            return;
        }
        list.innerHTML = items.map((p) => {
            const isSelected = activePatient && activePatient.id === p.id;
            const latestG = p.latest_glucose?.reading_value ?? p.glucose_logs?.[0]?.reading_value;
            const isCritical = latestG && (latestG < 70 || latestG > 250);
            return `
                <button type="button" onclick="selectPatientById(${p.id})"
                    class="flex items-center justify-between rounded-2xl border p-4 text-left transition ${
                        isSelected ? 'border-indigo-500 bg-indigo-50/70 ring-2 ring-indigo-200' : 'border-slate-200 bg-white hover:border-indigo-300'
                    }">
                    <div>
                        <p class="font-extrabold text-slate-900">${escapeHtml(p.user?.name || 'Patient')}</p>
                        <p class="mt-0.5 text-xs font-bold uppercase text-indigo-600">${escapeHtml(p.diabetes_type || 'diabetes')}</p>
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

    const renderPatientLogs = (type) => {
        activeLogType = type;
        const container = document.getElementById('docLogsContainer');
        if (!activePatientDetails) {
            container.innerHTML = '<p class="text-xs text-slate-400">Select a patient first.</p>';
            return;
        }

        const logsObj = activePatientDetails.logs || {};
        const rows = type === 'glucose'
            ? (logsObj.glucose || [])
            : type === 'meals'
                ? (logsObj.meals || [])
                : (logsObj.insulin || []);

        if (!rows.length) {
            container.innerHTML = `<p class="text-sm text-slate-400">No ${escapeHtml(type)} logs recorded yet.</p>`;
            return;
        }

        container.innerHTML = `<div class="divide-y divide-slate-100">${rows.slice(0, 20).map((r) => {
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
                        <p class="font-bold text-slate-800">${escapeHtml(title)}</p>
                        <p class="text-xs text-slate-400">${escapeHtml(r.logged_date || '')} ${escapeHtml(r.logged_time || '')} ${r.notes ? '· ' + escapeHtml(r.notes) : ''}</p>
                    </div>
                    <span class="rounded-lg px-2.5 py-1 text-xs font-bold ${badgeClass}">
                        ${escapeHtml(r.meal_type || r.measurement_time || r.insulin_type || type)}
                    </span>
                </div>`;
        }).join('')}</div>`;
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
                <div class="flex items-center justify-between">
                    <p class="font-extrabold text-slate-900">${escapeHtml(pl.title)}</p>
                    ${pl.is_active ? '<span class="rounded-full bg-indigo-600 px-2.5 py-0.5 text-[10px] font-bold text-white">Active</span>' : ''}
                </div>
                <p class="mt-1 text-slate-600">${escapeHtml(pl.instructions || '')}</p>
                <p class="mt-2 text-[11px] font-bold text-slate-500">
                    Regimen: ${escapeHtml(pl.insulin_regimen)} · ICR: ${pl.insulin_carb_ratio ?? '—'} · ISF: ${pl.insulin_sensitivity_factor ?? '—'} · Basal: ${pl.basal_dose_units ?? '—'}u
                </p>
            </div>`).join('');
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
            const full = data.patient || {};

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

    window.selectPatientById = (id) => {
        const found = patients.find((p) => p.id === id);
        if (found) selectPatient(found);
    };

    const loadPatients = async () => {
        const list = document.getElementById('patientsList');
        try {
            const data = await api('/api/doctor/patients');
            patients = data.patients || [];
            document.getElementById('kpiPatients').textContent = String(patients.length);
            renderPatients(patients);
            renderRadar(patients);

            if (patients.length > 0) {
                const keep = activePatient && patients.find((p) => p.id === activePatient.id);
                await selectPatient(keep || patients[0]);
            } else {
                document.getElementById('patientWorkspace').classList.add('hidden');
            }
        } catch (err) {
            list.innerHTML = `<div class="col-span-full rounded-2xl bg-rose-50 p-4 text-xs font-bold text-rose-600">${escapeHtml(err.message)}</div>`;
        }
    };

    document.getElementById('patientSearch').addEventListener('input', (e) => {
        const q = e.target.value.toLowerCase();
        renderPatients(patients.filter((p) => (p.user?.name || '').toLowerCase().includes(q)));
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
                b.className = 'doc-tab-btn rounded-xl bg-white px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-100';
            });
            btn.className = 'doc-tab-btn rounded-xl bg-indigo-600 px-4 py-2 text-xs font-extrabold text-white';
            document.querySelectorAll('.doc-tab-panel').forEach((p) => p.classList.add('hidden'));
            document.getElementById('doc-tab-' + btn.dataset.tab).classList.remove('hidden');
        });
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
            await selectPatient(activePatient);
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
                '<div class="col-span-full rounded-2xl border border-amber-200 bg-amber-50 p-5 text-xs font-bold text-amber-800">Patients unlock automatically once Admin approves your license.</div>';
            return;
        }

        await loadPatients();
    };

    init();
})();