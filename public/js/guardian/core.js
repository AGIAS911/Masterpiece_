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
        urls: {
            dashboard: appEl?.dataset.dashboardUrl || '/guardian/dashboard',
            doctors: appEl?.dataset.doctorsUrl || '/guardian/doctors',
            plans: appEl?.dataset.plansUrl || '/guardian/plans',
        },
        hooks: {},
    };
})();