(function () {
    const app = window.GuardianApp;
    if (!app) return;

    const { api, showToast, escapeHtml, formatDoctorName, formatDate, syncDoctorsNav, urls } = app;
    const STATUS_META = {
        pending_review: { label: 'Pending Doctor Review', cls: 'bg-amber-100 text-amber-800' },
        approved_unpaid: { label: 'Approved — Ready to Pay', cls: 'bg-indigo-100 text-indigo-700' },
        active: { label: 'Active', cls: 'bg-emerald-100 text-emerald-700' },
        rejected: { label: 'Declined', cls: 'bg-rose-100 text-rose-700' },
        cancelled: { label: 'Cancelled', cls: 'bg-slate-200 text-slate-600' },
        expired: { label: 'Expired', cls: 'bg-slate-200 text-slate-600' },
    };

    const renderDoctorSubscriptions = (subs) => {
        const list = document.getElementById('plansCareSubsList');
        if (!list) return;

        syncDoctorsNav(subs);

        if (!subs.length) {
            list.innerHTML = `<p class="rounded-2xl bg-slate-50 py-5 text-center text-xs font-semibold text-slate-400">
                You have no doctor care subscriptions yet.
            </p>`;
            return;
        }

        list.innerHTML = subs.map((sub) => {
            const meta = STATUS_META[sub.status] || { label: sub.status, cls: 'bg-slate-100 text-slate-700' };
            const kidsNames = (sub.patients || []).map((p) => p.user?.name || 'Child').join(', ');
            const hasDiscount = Number(sub.discount_amount || 0) > 0;
            const canCancel = ['pending_review', 'approved_unpaid', 'active'].includes(sub.status);

            return `
                <div class="flex flex-col justify-between gap-3 rounded-2xl border border-slate-200 bg-slate-50/70 p-4 sm:flex-row sm:items-center">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="text-sm font-extrabold text-slate-900">${escapeHtml(formatDoctorName(sub.doctor?.user?.name))}</p>
                            <span class="rounded-full px-2.5 py-0.5 text-[10px] font-extrabold ${meta.cls}">${meta.label}</span>
                        </div>
                        <p class="text-xs font-semibold text-slate-600">
                            Children (${sub.children_count}): <span class="text-slate-900">${escapeHtml(kidsNames)}</span>
                        </p>
                        <p class="text-xs font-bold text-indigo-700">
                            ${hasDiscount ? `<span class="mr-1.5 text-slate-400 line-through">${sub.subtotal_amount} JOD</span>` : ''}
                            ${sub.final_amount} JOD / month
                            ${hasDiscount ? `<span class="ml-1 rounded-md bg-emerald-100 px-1.5 py-0.5 text-[10px] text-emerald-700">-${sub.discount_amount} JOD Discount</span>` : ''}
                        </p>
                        ${sub.ends_at && sub.status === 'active' ? `<p class="text-[11px] font-semibold text-emerald-700">Active until ${escapeHtml(formatDate(sub.ends_at))}</p>` : ''}
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        ${sub.status === 'approved_unpaid' ? `
                            <button type="button" onclick="payCareSubFromPlans(${sub.id}, this)"
                                class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-extrabold text-white shadow-sm hover:bg-indigo-700 disabled:opacity-60">
                                Pay ${sub.final_amount} JOD (Stripe)
                            </button>` : ''}
                        ${canCancel ? `
                            <button type="button" onclick="cancelCareSubFromPlans(${sub.id}, '${sub.status}', this)"
                                class="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2 text-xs font-extrabold text-rose-600 hover:bg-rose-100 disabled:opacity-60">
                                ${sub.status === 'active' ? 'Cancel Subscription' : 'Cancel Request'}
                            </button>` : ''}
                    </div>
                </div>`;
        }).join('');
    };

    window.payCareSubFromPlans = async (id, btnEl) => {
        if (btnEl) {
            btnEl.disabled = true;
            btnEl.textContent = 'Redirecting to Stripe...';
        }
        try {
            const res = await api(`/api/guardian/care-subscriptions/${id}/stripe/checkout`, {
                method: 'POST',
                body: JSON.stringify({ return_to: 'plans' }),
            });
            window.location.href = res.checkout_url;
        } catch (err) {
            showToast(err.message, true);
            if (btnEl) {
                btnEl.disabled = false;
                btnEl.textContent = 'Pay via Stripe';
            }
        }
    };

    window.cancelCareSubFromPlans = async (id, status, btnEl) => {
        const result = await Swal.fire({
            title: status === 'active' ? 'Cancel Doctor Subscription?' : 'Cancel Care Request?',
            text: status === 'active'
                ? 'This will end the active follow-up link with this doctor for the covered children.'
                : 'Your pending care request will be withdrawn.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#e11d48',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Yes, cancel',
            cancelButtonText: 'Keep it',
        });

        if (!result.isConfirmed) return;

        if (btnEl) btnEl.disabled = true;
        try {
            const res = await api(`/api/guardian/care-subscriptions/${id}/cancel`, { method: 'POST' });
            showToast(res.message || 'Cancelled.');
            await loadPlansData();
        } catch (err) {
            showToast(err.message, true);
            if (btnEl) btnEl.disabled = false;
        }
    };

    const loadPlansData = async () => {
        const upgradeBtn = document.getElementById('upgradePlanBtn');
        const cancelBtn = document.getElementById('cancelPlanBtn');
        const badge = document.getElementById('currentPlanBadge');

        try {
            const [subData, depData, careData] = await Promise.all([
                api('/api/subscriptions/current'),
                api('/api/guardian/dependents'),
                api('/api/guardian/care-subscriptions'),
            ]);

            renderDoctorSubscriptions(careData.care_subscriptions || []);

            const dependents = depData.dependents || [];
            const quota = depData.quota || {};
            const maxC = quota.children_limit === null || quota.children_limit === undefined
                ? 'Unlimited'
                : quota.children_limit;
            const dailyAi = quota.features?.max_daily_ai_meals ?? 2;
            const planLabel = quota.plan_name || 'Free Tier';

            document.getElementById('currentPlanName').textContent = planLabel;
            document.getElementById('currentPlanDetails').textContent =
                `Using ${dependents.length} of ${maxC} child slots · Daily AI Meal limit: ${dailyAi}/day`;

            const active = subData.active_subscription;
            const isPaidActive = active && Number(active.plan?.price || 0) > 0;
            const endDate = formatDate(active?.to_date);

            if (isPaidActive) {
                upgradeBtn.disabled = true;
                upgradeBtn.className = 'mt-6 w-full rounded-2xl border border-emerald-200 bg-emerald-50 py-3.5 text-xs font-extrabold text-emerald-700 cursor-not-allowed';

                if (active.status === 'cancelled') {
                    upgradeBtn.textContent = `Cancelled — Active until ${endDate}`;
                    badge.textContent = `Ends ${endDate} (No Renewal)`;
                    cancelBtn.classList.add('hidden');
                } else {
                    upgradeBtn.textContent = `Current Active Plan (Until ${endDate})`;
                    badge.textContent = `Active until ${endDate}`;
                    cancelBtn.classList.remove('hidden');
                }
            }
            else {
                upgradeBtn.disabled = false;
                upgradeBtn.textContent = 'Upgrade to Family Care';
                upgradeBtn.className = 'mt-6 w-full rounded-2xl bg-indigo-600 py-3.5 text-xs font-extrabold text-white shadow-md shadow-indigo-200 transition hover:bg-indigo-700';
                badge.textContent = 'Free Tier';
                cancelBtn.classList.add('hidden');
            }
        } catch (err) {
            showToast(err.message, true);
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
            const res = await api('/api/subscriptions/cancel', { method: 'POST' });
            showToast(res.message || 'Subscription cancelled.');
            await loadPlansData();
        } catch (err) {
            showToast(err.message, true);
        } finally {
            btn.disabled = false;
        }
    };

    const urlParams = new URLSearchParams(window.location.search);
    const stripeSessionId = urlParams.get('stripe_session_id');
    const careSessionId = urlParams.get('care_stripe_session_id');

    if (stripeSessionId) {
        api('/api/subscriptions/stripe/verify', {
            method: 'POST',
            body: JSON.stringify({ session_id: stripeSessionId }),
        }).then(async (res) => {
            showToast(res.message || 'Family Care plan activated!');
            window.history.replaceState({}, '', urls.plans);
            await loadPlansData();
        }).catch(async (err) => {
            showToast(err.message, true);
            window.history.replaceState({}, '', urls.plans);
            await loadPlansData();
        });
    } else if (careSessionId) {
        api('/api/guardian/care-subscriptions/stripe/verify', {
            method: 'POST',
            body: JSON.stringify({ session_id: careSessionId }),
        }).then(async (res) => {
            showToast(res.message || 'Doctor care subscription activated!');
            window.history.replaceState({}, '', urls.plans);
            await loadPlansData();
        }).catch(async (err) => {
            showToast(err.message, true);
            window.history.replaceState({}, '', urls.plans);
            await loadPlansData();
        });
    } else if (urlParams.get('stripe_canceled') || urlParams.get('care_stripe_canceled')) {
        showToast('Stripe checkout was canceled.', true);
        window.history.replaceState({}, '', urls.plans);
        loadPlansData();
    } else {
        loadPlansData();
    }
})();