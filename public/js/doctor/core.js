(function () {
    const token = localStorage.getItem('tawazun_token');
    const role = localStorage.getItem('tawazun_role');
    const user = JSON.parse(localStorage.getItem('tawazun_user') || '{}');

    if (!token || role !== 'doctor') {
        window.location.href = '/login?role=doctor';
        return;
    }

    const cleanDocName = String(user.name || 'Specialist').trim().replace(/^dr\.?\s+/i, '');
    const nameEl = document.getElementById('doctorName');
    if (nameEl) {
        nameEl.textContent = `Dr. ${cleanDocName}`;
    }

    const Toast = Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 3500,
        timerProgressBar: true,
    });

    const showToast = (msg, isError = false) => {
        Toast.fire({ icon: isError ? 'error' : 'success', title: msg });
    };

    const escapeHtml = (value) => String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');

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
            window.location.href = '/login?role=doctor';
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

    const loadDoctorContext = async () => {
        try {
            const data = await api('/api/doctor/profile');
            const profileUser = data.user || {};
            const doctor = profileUser.doctor || data.doctor || {};
            const approved = doctor.status === 'approved';

            const badge = document.getElementById('doctorStatusBadge');
            const banner = document.getElementById('pendingBanner');

            if (badge) {
                badge.classList.remove('hidden');
                if (approved) {
                    badge.textContent = 'Verified';
                    badge.className = 'rounded-full bg-emerald-100 px-2.5 py-1 text-[11px] font-extrabold uppercase text-emerald-700';
                } else {
                    badge.textContent = doctor.status || 'Pending';
                    badge.className = 'rounded-full bg-amber-100 px-2.5 py-1 text-[11px] font-extrabold uppercase text-amber-800';
                }
            }

            if (banner) {
                banner.classList.toggle('hidden', approved);
            }

            if (approved) {
                try {
                    const reqData = await api('/api/doctor/care-requests?status=pending_review');
                    const count = reqData.pending_count ?? (reqData.care_requests || []).length;
                    const navBadge = document.getElementById('navPendingRequestsBadge');
                    if (navBadge) {
                        navBadge.textContent = String(count);
                        navBadge.classList.toggle('hidden', count <= 0);
                    }
                    return { approved, doctor, user: profileUser, quota: data.quota || {}, pendingRequestsCount: count };
                } catch {}
            }

            return { approved, doctor, user: profileUser, quota: data.quota || {}, pendingRequestsCount: 0 };
        } catch {
            return { approved: false, doctor: {}, user: {}, quota: {}, pendingRequestsCount: 0 };
        }
    };

    document.getElementById('logoutBtn')?.addEventListener('click', async () => {
        try { await api('/api/auth/logout', { method: 'POST' }); } catch {}
        localStorage.clear();
        window.location.href = '/portal';
    });

    const appEl = document.getElementById('doctorApp');

    window.DoctorApp = {
        api,
        showToast,
        escapeHtml,
        formatDate,
        formatTime,
        formatDateTime,
        loadDoctorContext,
        urls: {
            dashboard: appEl?.dataset.dashboardUrl || '/doctor/dashboard',
            requests: appEl?.dataset.requestsUrl || '/doctor/requests',
            appointments: appEl?.dataset.appointmentsUrl || '/doctor/appointments',
            schedule: appEl?.dataset.scheduleUrl || '/doctor/schedule',
            profile: appEl?.dataset.profileUrl || '/doctor/profile',
            plans: appEl?.dataset.plansUrl || '/doctor/plans',
        },
    };
})();