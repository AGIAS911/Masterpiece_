(function () {
    const app = window.GuardianApp;
    if (!app) return;

    const { api, showToast, escapeHtml, urls } = app;

    const params = new URLSearchParams(window.location.search);
    if (params.get('stripe_session_id') || params.get('stripe_canceled')) {
        window.location.replace(urls.plans + window.location.search);
        return;
    }

    let dependents = [];
    let activeChild = null;
    let activeLogType = 'glucose';
    let pendingAiAnalysis = null;
    let pendingAiMeta = null;

    const statusPill = (status) => {
        if (status === 'pending') {
            return '<span class="rounded-lg bg-amber-100 px-2 py-0.5 text-[11px] font-bold text-amber-700">Pending</span>';
        }
        if (status === 'rejected') {
            return '<span class="rounded-lg bg-rose-100 px-2 py-0.5 text-[11px] font-bold text-rose-700">Rejected</span>';
        }
        return '<span class="rounded-lg bg-emerald-100 px-2 py-0.5 text-[11px] font-bold text-emerald-700">Verified</span>';
    };

    const loadDependents = async () => {
        try {
            const data = await api('/api/guardian/dependents');
            dependents = data.dependents || [];
            const quota = data.quota || {};

            const maxC = quota.max_children ?? 1;
            const planLabel = quota.plan_name || 'Free Plan';
            document.getElementById('quotaText').textContent =
                `Plan: ${planLabel} · Children: ${dependents.length} / ${maxC}`;

            renderChildren();
            if (dependents.length > 0) {
                const keep = activeChild && dependents.find((c) => c.id === activeChild.id);
                selectChild(keep || dependents[0]);
            } else {
                document.getElementById('workspaceSection').classList.add('hidden');
            }

            if (typeof app.loadPendingVerifications === 'function') {
                await app.loadPendingVerifications();
            }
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

        list.innerHTML = dependents.map((c) => {
            const isSelected = activeChild && activeChild.id === c.id;
            const xp = c.gamification?.total_xp ?? 0;
            const lvl = c.gamification?.current_level ?? 1;
            return `
                <button type="button" onclick="selectChildById(${c.id})"
                    class="flex items-center justify-between rounded-2xl border p-4 text-left transition ${isSelected ? 'border-indigo-500 bg-indigo-50/70 ring-2 ring-indigo-200' : 'border-slate-200 bg-white hover:border-indigo-300'
                }">
                    <div>
                        <p class="font-extrabold text-slate-900">${escapeHtml(c.user?.name || 'Child')}</p>
                        <p class="mt-0.5 font-mono text-xs font-bold text-indigo-600">${escapeHtml(c.login_code)}</p>
                    </div>
                    <div class="text-right">
                        <span class="rounded-lg bg-amber-100 px-2 py-0.5 text-[11px] font-extrabold text-amber-800">Lvl ${lvl}</span>
                        <p class="mt-1 text-[11px] font-bold text-slate-500">${xp} XP</p>
                    </div>
                </button>`;
        }).join('');
    };

    window.selectChildById = (id) => {
        const found = dependents.find((c) => c.id === id);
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
        const dailyBox = document.getElementById('dailySummaryResult');
        if (dailyBox) {
            dailyBox.innerHTML = 'Pick a date and click <strong>Generate End-of-Day Report</strong> to get today\'s AI summary and smart parent alerts.';
        }
        document.getElementById('dailySummaryUpgradeBox')?.classList.add('hidden');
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
            document.getElementById('overviewStats').innerHTML = `<p class="col-span-full text-xs text-rose-500">${escapeHtml(err.message)}</p>`;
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
                container.innerHTML = `<p class="text-sm text-slate-400">No ${escapeHtml(type)} logs recorded yet.</p>`;
                return;
            }
            container.innerHTML = `<div class="divide-y divide-slate-100">${rows.slice(0, 15).map((r) => `
                <div class="flex items-center justify-between gap-2 py-3 text-sm">
                    <div>
                        <p class="font-bold text-slate-800">${escapeHtml(r.food_name || (r.reading_value ? r.reading_value + ' mg/dL' : null) || (r.units ? r.units + ' units' : 'Entry'))}</p>
                        <p class="text-xs text-slate-400">${escapeHtml(r.logged_date || '')} ${escapeHtml(r.logged_time || '')}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        ${r.verification_status ? statusPill(r.verification_status) : ''}
                        <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-600">${escapeHtml(r.meal_type || r.measurement_time || r.reading_type || r.insulin_type || type)}</span>
                    </div>
                </div>`).join('')}</div>`;
        } catch (err) {
            container.innerHTML = `<p class="text-xs text-rose-500">${escapeHtml(err.message)}</p>`;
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
            list.innerHTML = items.map((a) => `
                <div class="flex items-center justify-between rounded-2xl border border-slate-100 bg-slate-50 p-4">
                    <div>
                        <p class="font-bold text-slate-900">Dr. ${escapeHtml(a.doctor?.user?.name || 'Specialist')}</p>
                        <p class="text-xs text-slate-500">${escapeHtml(a.appointment_date || '')} · ${escapeHtml(a.start_time || '')} · ${escapeHtml(a.consultation_type || '')}</p>
                    </div>
                    <span class="rounded-full bg-indigo-100 px-3 py-1 text-xs font-extrabold text-indigo-700">${escapeHtml(a.status)}</span>
                </div>`).join('');
        } catch (err) {
            list.innerHTML = `<p class="text-xs text-rose-500">${escapeHtml(err.message)}</p>`;
        }
    };

    document.querySelectorAll('.tab-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.tab-btn').forEach((b) => {
                b.className = 'tab-btn rounded-xl bg-white px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-100';
            });
            btn.className = 'tab-btn rounded-xl bg-indigo-600 px-4 py-2 text-xs font-extrabold text-white';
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
                    reason: payload.reason,
                }),
            });
            e.target.reset();
            showToast(res.message || 'XP updated silently.');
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
            payload.ui_mode = 'kids';
            payload.health_condition = 'diabetes';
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
                            <p class="text-[11px] font-semibold text-slate-500">${escapeHtml(res.date || date)}</p>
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
            btn.textContent = 'Generate End-of-Day Report';
        }
    });

    document.getElementById('weeklySummaryBtn').onclick = async () => {
        if (!activeChild) return;
        const box = document.getElementById('weeklySummaryResult');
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
            box.textContent = err.message;
        }
    };

    document.getElementById('refreshAppointmentsBtn').onclick = loadAppointments;
    app.hooks.afterVerification = loadDependents;

    loadDependents();
})();