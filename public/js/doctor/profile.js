(function () {
    const app = window.DoctorApp;
    if (!app) return;

    const { api, showToast, escapeHtml, loadDoctorContext, urls } = app;

    const fillProfileForm = (d) => {
        document.getElementById('profSpec').value = d.specialization || '';
        document.getElementById('profExp').value = d.experience_years ?? 0;
        document.getElementById('profMonthlyFee').value = d.monthly_care_fee ?? 0;
        document.getElementById('profMode').value = d.consultation_mode || 'both';
        document.getElementById('profOnlineFee').value = d.online_fee ?? 0;
        document.getElementById('profClinicFee').value = d.clinic_fee ?? 0;
        document.getElementById('profAddress').value = d.clinic_address || '';
        document.getElementById('profBio').value = d.bio || '';
    };

    document.getElementById('doctorProfileForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const btn = document.getElementById('saveProfileBtn');
        btn.disabled = true;
        try {
            const payload = Object.fromEntries(new FormData(e.target).entries());
            await api('/api/doctor/profile', { method: 'PUT', body: JSON.stringify(payload) });
            showToast('Profile and monthly care fee updated!');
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
            const plans = (plansRes.plans || plansRes.data || []).filter((p) => p.target_role === 'doctor');
            const cancelBtn = document.getElementById('docCancelPlanBtn');

            if (active && Number(active.plan?.price || 0) > 0) {
                document.getElementById('docPlanName').textContent = active.plan.name;
                document.getElementById('docPlanMeta').textContent = `Valid until ${active.to_date}`;
                document.getElementById('docPlanBadge').textContent =
                    active.status === 'cancelled' ? 'Cancelled (No Renewal)' : 'Active';
                cancelBtn.classList.toggle('hidden', active.status === 'cancelled');
            } else {
                document.getElementById('docPlanName').textContent = active?.plan?.name || 'Starter Clinic';
                document.getElementById('docPlanMeta').textContent = 'Upgrade to unlock unlimited patients & AI Clinical Briefs.';
                document.getElementById('docPlanBadge').textContent = active?.is_trial ? '1-Month Free Trial' : 'Free Tier';
                cancelBtn.classList.add('hidden');
            }

            const isPaidActive = active && Number(active.plan?.price || 0) > 0;
            document.getElementById('docPlansContainer').innerHTML = plans.map((pl) => `
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="font-extrabold text-slate-900">${escapeHtml(pl.name)}</p>
                            <p class="text-xs font-bold text-indigo-600">${pl.price} JOD / ${pl.duration} days</p>
                        </div>
                        <button type="button" ${isPaidActive ? 'disabled' : ''}
                            onclick="checkoutDoctorPlan(${pl.id}, '${escapeHtml(pl.slug)}')"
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
                body: JSON.stringify({ plan_id: planId, plan_slug: slug }),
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
            window.history.replaceState({}, '', urls.profile);
        } else if (params.get('stripe_canceled')) {
            showToast('Stripe checkout was canceled.', true);
            window.history.replaceState({}, '', urls.profile);
        }

        const ctx = await loadDoctorContext();
        fillProfileForm(ctx.doctor || {});
        await loadDoctorSubscription();
    };

    init();
})();