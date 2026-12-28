(function () {
    const app = window.DoctorApp;
    if (!app) return;

    const { api, showToast, escapeHtml, loadDoctorContext } = app;
    const DAY_NAMES = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
    let isApproved = false;

    const loadSchedules = async () => {
        const list = document.getElementById('schedulesList');
        try {
            const data = await api('/api/doctor/schedules');
            const items = data.schedules || data.data || [];
            if (!items.length) {
                list.innerHTML = '<p class="text-sm text-slate-400">No availability slots configured yet.</p>';
                return;
            }
            list.innerHTML = items.map((s) => `
                <div class="flex items-center justify-between rounded-2xl border border-slate-100 bg-slate-50 p-4">
                    <div>
                        <p class="font-extrabold text-slate-900">${DAY_NAMES[s.day_of_week] ?? 'Day'}</p>
                        <p class="text-xs text-slate-500">${(s.start_time || '').slice(0, 5)} – ${(s.end_time || '').slice(0, 5)} · ${s.slot_duration_minutes} min · ${(s.session_type || 'both').replace('_', ' ')}</p>
                    </div>
                    <button type="button" onclick="deleteSchedule(${s.id})"
                        class="rounded-xl border border-rose-200 bg-white px-3 py-1.5 text-xs font-bold text-rose-600 hover:bg-rose-50">
                        Remove
                    </button>
                </div>`).join('');
        } catch (err) {
            list.innerHTML = `<p class="text-xs text-rose-500">${escapeHtml(err.message)}</p>`;
        }
    };

    document.getElementById('scheduleForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!isApproved) {
            showToast('Schedule unlocks once Admin approves your license.', true);
            return;
        }
        const btn = document.getElementById('addScheduleBtn');
        btn.disabled = true;
        try {
            const payload = Object.fromEntries(new FormData(e.target).entries());
            await api('/api/doctor/schedules', { method: 'POST', body: JSON.stringify(payload) });
            showToast('Schedule slot added!');
            await loadSchedules();
        } catch (err) {
            showToast(err.message, true);
        } finally {
            btn.disabled = false;
        }
    });

    window.deleteSchedule = async (id) => {
        const result = await Swal.fire({
            title: 'Remove this time block?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#e11d48',
            confirmButtonText: 'Yes, remove',
        });
        if (!result.isConfirmed) return;

        try {
            await api(`/api/doctor/schedules/${id}`, { method: 'DELETE' });
            showToast('Schedule block removed.');
            await loadSchedules();
        } catch (err) {
            showToast(err.message, true);
        }
    };

    const init = async () => {
        const ctx = await loadDoctorContext();
        isApproved = ctx.approved;
        if (!isApproved) {
            document.getElementById('schedulesList').innerHTML =
                '<div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs font-bold text-amber-800">Weekly schedule unlocks automatically once Admin approves your license.</div>';
            return;
        }
        await loadSchedules();
    };

    init();
})();