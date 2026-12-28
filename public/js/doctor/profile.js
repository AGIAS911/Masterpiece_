(function () {
    const app = window.DoctorApp;
    if (!app) return;

    const { api, showToast, loadDoctorContext, urls } = app;

    const params = new URLSearchParams(window.location.search);
    if (params.get('stripe_session_id') || params.get('stripe_canceled')) {
        window.location.replace(urls.plans + window.location.search);
        return;
    }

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

    const init = async () => {
        const ctx = await loadDoctorContext();
        fillProfileForm(ctx.doctor || {});
    };

    init();
})();