(function () {
    const token = localStorage.getItem('tawazun_token');
    const role = localStorage.getItem('tawazun_role');
    const user = JSON.parse(localStorage.getItem('tawazun_user') || '{}');

    if (!token || role !== 'guardian') {
        window.location.href = '/login?role=guardian';
        return;
    }

    const nameEl = document.getElementById('guardianName');
    if (nameEl) {
        nameEl.textContent = user.name || 'Guardian';
    }

    const Toast = Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 3500,
        timerProgressBar: true,
    });

    const showToast = (msg, isError = false) => {
        Toast.fire({
            icon: isError ? 'error' : 'success',
            title: msg,
        });
    };

    const escapeHtml = (value) => String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');

    const formatDoctorName = (name) => {
        const clean = String(name || 'Specialist').trim().replace(/^dr\.?\s+/i, '');
        return `Dr. ${clean}`;
    };

    const formatDate = (val) => {
        if (!val) return '—';
        const match = String(val).match(/(\d{4})-(\d{2})-(\d{2})/);
        if (!match) return String(val);
        const date = new Date(Number(match[1]), Number(match[2]) - 1, Number(match[3]));
        return date.toLocaleDateString('en-US', {
            month: 'short',
            day: 'numeric',
            year: 'numeric',
        });
    };

    const formatTime = (val) => {
        if (!val) return '';
        const match = String(val).match(/(\d{1,2}):(\d{2})/);
        if (!match) return String(val);
        let hours = Number(match[1]);
        const minutes = match[2];
        const period = hours >= 12 ? 'PM' : 'AM';
        hours = hours % 12 || 12;
        return `${hours}:${minutes} ${period}`;
    };

    const formatDateTime = (dateVal, timeVal) => {
        const d = dateVal ? formatDate(dateVal) : '';
        const t = timeVal ? formatTime(timeVal) : '';
        if (d && t) return `${d} · ${t}`;
        return d || t || '—';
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
            window.location.href = '/login?role=guardian';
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

    const syncDoctorsNav = (subs = []) => {
        const labelEl = document.getElementById('navDoctorsLabel');
        const badgeEl = document.getElementById('navDoctorsBadge');
        if (!labelEl) return;

        const activeCount = subs.filter((s) => s.status === 'active').length;
        const readyToPayCount = subs.filter((s) => s.status === 'approved_unpaid').length;

        if (activeCount > 0 || readyToPayCount > 0) {
            labelEl.textContent = activeCount > 1 ? 'My Doctors' : 'My Doctor';
        } else {
            labelEl.textContent = 'Find Doctors';
        }

        if (badgeEl) {
            if (readyToPayCount > 0) {
                badgeEl.textContent = String(readyToPayCount);
                badgeEl.classList.remove('hidden');
            } else {
                badgeEl.classList.add('hidden');
            }
        }
    };

    const refreshDoctorsNav = async () => {
        try {
            const res = await api('/api/guardian/care-subscriptions');
            syncDoctorsNav(res.care_subscriptions || []);
        } catch {}
    };

    document.getElementById('logoutBtn')?.addEventListener('click', async () => {
        try {
            await api('/api/auth/logout', { method: 'POST' });
        } catch {}
        localStorage.clear();
        window.location.href = '/portal';
    });

    const appEl = document.getElementById('guardianApp');

    window.GuardianApp = {
        api,
        showToast,
        escapeHtml,
        formatDoctorName,
        formatDate,
        formatTime,
        formatDateTime,
        syncDoctorsNav,
        refreshDoctorsNav,
        urls: {
            dashboard: appEl?.dataset.dashboardUrl || '/guardian/dashboard',
            doctors: appEl?.dataset.doctorsUrl || '/guardian/doctors',
            plans: appEl?.dataset.plansUrl || '/guardian/plans',
        },
        hooks: {},
    };

    refreshDoctorsNav();
})();