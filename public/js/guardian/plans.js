(function () {
    const app = window.GuardianApp;
    if (!app) return;

    const { api, showToast, urls } = app;

    const loadPlansData = async () => {
        const upgradeBtn = document.getElementById('upgradePlanBtn');
        const cancelBtn = document.getElementById('cancelPlanBtn');
        const badge = document.getElementById('currentPlanBadge');

        try {
            const [subData, depData] = await Promise.all([
                api('/api/subscriptions/current'),
                api('/api/guardian/dependents'),
            ]);

            const dependents = depData.dependents || [];
            const quota = depData.quota || {};
            const maxC = quota.max_children ?? 1;
            const planLabel = quota.plan_name || 'Free Plan';

            document.getElementById('currentPlanName').textContent = planLabel;
            document.getElementById('currentPlanDetails').textContent =
                `Using ${dependents.length} of ${maxC} child slots · Daily AI Meal limit: ${quota.max_daily_ai_meals ?? 3}/day`;

            const active = subData.active_subscription;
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
    } else if (urlParams.get('stripe_canceled')) {
        showToast('Stripe checkout was canceled.', true);
        window.history.replaceState({}, '', urls.plans);
        loadPlansData();
    } else {
        loadPlansData();
    }
})();