(function () {
    const app = window.DoctorApp;
    if (!app) return;

    const { api, showToast, escapeHtml, loadDoctorContext, urls } = app;

    const formatDate = (val) => {
        if (!val) return '—';
        return String(val).slice(0, 10);
    };

    const parseFeatures = (raw) => {
        if (!raw) return {};
        if (typeof raw === 'string') {
            try {
                const parsed = JSON.parse(raw);
                return parsed && typeof parsed === 'object' ? parsed : {};
            } catch {
                return {};
            }
        }
        return typeof raw === 'object' ? raw : {};
    };

    const buildPlanFeatureList = (plan) => {
        const f = parseFeatures(plan.features);
        const items = [];
        const usedKeys = new Set();

        const pushBool = (key, label) => {
            if (key in f) {
                usedKeys.add(key);
                items.push({ included: Boolean(f[key]), text: label });
            }
        };

        if ('max_patients' in f) {
            usedKeys.add('max_patients');
            const limit = f.max_patients;
            const unlimited = limit === null || Number(limit) < 0 || Number(limit) >= 9999;
            items.push({
                included: true,
                text: unlimited
                    ? 'Unlimited active pediatric patients'
                    : `Up to ${limit} active pediatric patients`,
            });
        }

        pushBool('ai_brief', 'AI Pre-Visit Clinical Briefs');
        pushBool('critical_radar', 'Critical Glucose Radar (<70 / >250)');
        pushBool('priority_support', 'Priority Clinic Support');
        pushBool('analytics', 'Advanced Clinic Analytics');
        pushBool('multi_doctor', 'Multi-Doctor Center Support');

        if ('history_days' in f) {
            usedKeys.add('history_days');
            const days = f.history_days;
            items.push({
                included: true,
                text: days === null
                    ? 'Unlimited patient log history'
                    : `${days}-day patient log history`,
            });
        }

        Object.entries(f).forEach(([key, val]) => {
            if (usedKeys.has(key)) return;
            const readable = key.replace(/_/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase());
            if (typeof val === 'boolean') {
                items.push({ included: val, text: readable });
            } else if (val !== null && val !== '') {
                items.push({ included: true, text: `${readable}: ${val}` });
            }
        });

        items.push({ included: true, text: 'Monthly Care Subscriptions via Stripe' });
        items.push({ included: true, text: 'Insulin Treatment Plans & Bonus XP Gifts' });

        return items;
    };

    const getPlanMeta = (plan) => {
        const slug = String(plan.slug || '').toLowerCase();
        const price = Number(plan.price || 0);

        if (price <= 0 || slug.includes('trial')) {
            return { tag: 'Free Trial', tagCls: 'bg-cyan-100 text-cyan-700', highlight: false };
        }
        if (slug.includes('pro')) {
            return { tag: 'Most Popular', tagCls: 'bg-indigo-100 text-indigo-700', highlight: true };
        }
        if (slug.includes('center') || slug.includes('enterprise')) {
            return { tag: 'Medical Center', tagCls: 'bg-violet-100 text-violet-700', highlight: false };
        }
        return { tag: 'Starter Clinic', tagCls: 'bg-slate-100 text-slate-600', highlight: false };
    };

    const loadDoctorSubscription = async () => {
        const container = document.getElementById('docPlansContainer');
        const cancelBtn = document.getElementById('docCancelPlanBtn');

        try {
            const [cur, plansRes] = await Promise.all([
                api('/api/subscriptions/current'),
                api('/api/subscriptions/plans?target_role=doctor'),
            ]);

            const active = cur.active_subscription;
            const quota = cur.quota || {};
            const plans = (plansRes.plans || plansRes.data || []).filter((p) => p.target_role === 'doctor');

            const activePatients = quota.active_patients ?? 0;
            const maxPatients = quota.max_patients === null || quota.max_patients === undefined
                ? 'Unlimited'
                : quota.max_patients;

            const isPaidActive = active && Number(active.plan?.price || 0) > 0;
            const endDate = formatDate(active?.to_date);

            if (isPaidActive) {
                document.getElementById('docPlanName').textContent = active.plan.name;
                document.getElementById('docPlanMeta').textContent =
                    `Valid until ${endDate} · Active patients: ${activePatients} / ${maxPatients}`;
                document.getElementById('docPlanBadge').textContent =
                    active.status === 'cancelled' ? `Ends ${endDate} (No Renewal)` : 'Active';
                cancelBtn.classList.toggle('hidden', active.status === 'cancelled');
            } else if (active) {
                document.getElementById('docPlanName').textContent = active.plan?.name || 'Free Trial';
                document.getElementById('docPlanMeta').textContent =
                    `Valid until ${endDate} · Active patients: ${activePatients} / ${maxPatients}`;
                document.getElementById('docPlanBadge').textContent =
                    active.is_trial ? '1-Month Free Trial' : 'Active';
                cancelBtn.classList.add('hidden');
            } else {
                document.getElementById('docPlanName').textContent = 'No Active Plan';
                document.getElementById('docPlanMeta').textContent =
                    `Active patients: ${activePatients} / ${maxPatients} · Choose a plan below to unlock higher limits and AI Briefs.`;
                document.getElementById('docPlanBadge').textContent = 'Free Tier';
                cancelBtn.classList.add('hidden');
            }

            if (!plans.length) {
                container.innerHTML = `<div class="col-span-full rounded-3xl border border-dashed border-slate-200 bg-white p-8 text-center text-sm text-slate-400">
                    No doctor subscription plans configured yet.
                </div>`;
                return;
            }

            container.innerHTML = plans.map((pl) => {
                const isCurrent = active && (active.plan?.slug === pl.slug || Number(active.sub_id) === Number(pl.id));
                const isFree = Number(pl.price || 0) <= 0;
                const disabled = isCurrent || isPaidActive;
                const meta = getPlanMeta(pl);
                const features = buildPlanFeatureList(pl);

                let buttonLabel = isFree ? 'Start Free Trial' : 'Subscribe via Stripe';
                if (isCurrent) {
                    buttonLabel = 'Current Plan';
                } else if (isPaidActive) {
                    buttonLabel = 'Active Plan Running';
                }

                return `
                    <div class="flex flex-col justify-between rounded-3xl bg-white p-6 transition ${
                        isCurrent
                            ? 'border-2 border-emerald-500 shadow-lg shadow-emerald-100/70'
                            : meta.highlight
                                ? 'border-2 border-indigo-600 shadow-xl shadow-indigo-100/80'
                                : 'border border-slate-200 shadow-sm'
                    }">
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="rounded-full px-3 py-1 text-[11px] font-extrabold ${meta.tagCls}">${meta.tag}</span>
                                ${isCurrent ? '<span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[10px] font-extrabold text-emerald-700">Active</span>' : ''}
                            </div>

                            <h3 class="mt-4 text-lg font-extrabold text-slate-900">${escapeHtml(pl.name)}</h3>
                            <p class="mt-1 text-2xl font-extrabold text-indigo-600">
                                ${Number(pl.price || 0).toFixed(2).replace(/\.00$/, '')}
                                <span class="text-xs font-semibold text-slate-400">JOD / ${pl.duration} days</span>
                            </p>

                            <ul class="mt-5 space-y-2.5 border-t border-slate-100 pt-4 text-xs font-semibold">
                                ${features.map((item) => `
                                    <li class="flex items-start gap-2 ${item.included ? 'text-slate-700' : 'text-slate-400 line-through'}">
                                        <span class="${item.included ? 'text-emerald-600' : 'text-slate-300'} font-extrabold">${item.included ? '✓' : '✕'}</span>
                                        <span>${escapeHtml(item.text)}</span>
                                    </li>`).join('')}
                            </ul>
                        </div>

                        <button type="button" ${disabled ? 'disabled' : ''}
                            onclick="selectDoctorPlan(${pl.id}, '${escapeHtml(pl.slug)}', ${Number(pl.price || 0)}, this)"
                            class="mt-6 w-full rounded-2xl py-3 text-xs font-extrabold transition ${
                                isCurrent
                                    ? 'cursor-not-allowed border border-emerald-200 bg-emerald-50 text-emerald-700'
                                    : disabled
                                        ? 'cursor-not-allowed bg-slate-100 text-slate-400'
                                        : 'bg-indigo-600 text-white shadow-md shadow-indigo-200 hover:bg-indigo-700'
                            }">
                            ${buttonLabel}
                        </button>
                    </div>`;
            }).join('');
        } catch (err) {
            container.innerHTML = `<div class="col-span-full rounded-2xl bg-rose-50 p-4 text-xs font-bold text-rose-600">${escapeHtml(err.message)}</div>`;
        }
    };

    window.selectDoctorPlan = async (planId, slug, price, btnEl) => {
        if (btnEl) {
            btnEl.disabled = true;
            btnEl.textContent = price <= 0 ? 'Activating...' : 'Redirecting to Stripe...';
        }
        try {
            if (price <= 0) {
                const res = await api('/api/subscriptions/subscribe', {
                    method: 'POST',
                    body: JSON.stringify({ plan_id: planId, plan_slug: slug }),
                });
                showToast(res.message || 'Trial plan activated!');
                await loadDoctorSubscription();
            } else {
                const res = await api('/api/subscriptions/stripe/checkout', {
                    method: 'POST',
                    body: JSON.stringify({ plan_id: planId, plan_slug: slug }),
                });
                window.location.href = res.checkout_url;
            }
        } catch (err) {
            showToast(err.message, true);
            await loadDoctorSubscription();
        }
    };

    document.getElementById('docCancelPlanBtn').onclick = async () => {
        const result = await Swal.fire({
            title: 'Cancel Clinic Subscription?',
            text: 'You will keep full access until the end of your billing cycle without renewal.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#e11d48',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Yes, cancel',
            cancelButtonText: 'Keep plan',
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

    const init = async () => {
        const params = new URLSearchParams(window.location.search);
        const sessionId = params.get('stripe_session_id');

        if (sessionId) {
            try {
                const res = await api('/api/subscriptions/stripe/verify', {
                    method: 'POST',
                    body: JSON.stringify({ session_id: sessionId }),
                });
                showToast(res.message || 'Clinic plan activated!');
            } catch (err) {
                showToast(err.message, true);
            }
            window.history.replaceState({}, '', urls.plans);
        } else if (params.get('stripe_canceled')) {
            showToast('Stripe checkout was canceled.', true);
            window.history.replaceState({}, '', urls.plans);
        }

        await loadDoctorContext();
        await loadDoctorSubscription();
    };

    init();
})();