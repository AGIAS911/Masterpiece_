(function () {
    const app = window.DoctorApp;
    if (!app) return;

    const { api, showToast, escapeHtml, loadDoctorContext } = app;

    let allAppointments = [];
    let apptFilter = 'all';

    const renderAppointments = () => {
        const list = document.getElementById('doctorAppointmentsList');
        const filtered = apptFilter === 'all'
            ? allAppointments
            : allAppointments.filter((a) => a.status === apptFilter);

        if (!filtered.length) {
            list.innerHTML = `<div class="rounded-3xl border border-dashed border-slate-200 bg-white p-8 text-center text-sm text-slate-400">
                No ${apptFilter === 'all' ? '' : escapeHtml(apptFilter)} appointments found.
            </div>`;
            return;
        }

        const badgeMap = {
            pending: 'bg-amber-100 text-amber-800',
            confirmed: 'bg-indigo-100 text-indigo-700',
            completed: 'bg-emerald-100 text-emerald-700',
            cancelled: 'bg-rose-100 text-rose-700',
        };

        list.innerHTML = filtered.map((a) => `
            <div class="flex flex-col justify-between gap-4 rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm sm:flex-row sm:items-center">
                <div>
                    <div class="flex items-center gap-2">
                        <h3 class="text-base font-extrabold text-slate-900">${escapeHtml(a.patient?.user?.name || 'Patient')}</h3>
                        <span class="rounded-full px-2.5 py-0.5 text-[11px] font-extrabold uppercase ${badgeMap[a.status] || 'bg-slate-100 text-slate-600'}">${escapeHtml(a.status)}</span>
                    </div>
                    <p class="mt-1 text-xs font-medium text-slate-500">
                        ${escapeHtml(a.appointment_date || '')} · ${escapeHtml(a.appointment_time || a.start_time || '')} · ${escapeHtml((a.type || a.consultation_type || 'online').toUpperCase())}
                    </p>
                    ${a.notes ? `<p class="mt-1 text-xs text-slate-600">Notes: ${escapeHtml(a.notes)}</p>` : ''}
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    ${a.meeting_url && a.status === 'confirmed'
                        ? `<a href="${escapeHtml(a.meeting_url)}" target="_blank" class="rounded-xl bg-cyan-600 px-3.5 py-2 text-xs font-extrabold text-white hover:bg-cyan-700">Join Video</a>`
                        : ''}
                    ${a.status === 'pending'
                        ? `<button type="button" onclick="updateApptStatus(${a.id}, 'confirmed')" class="rounded-xl bg-indigo-600 px-3.5 py-2 text-xs font-extrabold text-white hover:bg-indigo-700">Confirm</button>`
                        : ''}
                    ${a.status === 'confirmed'
                        ? `<button type="button" onclick="updateApptStatus(${a.id}, 'completed')" class="rounded-xl bg-emerald-600 px-3.5 py-2 text-xs font-extrabold text-white hover:bg-emerald-700">Complete</button>`
                        : ''}
                    ${(a.status === 'pending' || a.status === 'confirmed')
                        ? `<button type="button" onclick="updateApptStatus(${a.id}, 'cancelled')" class="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2 text-xs font-bold text-rose-600 hover:bg-rose-100">Cancel</button>`
                        : ''}
                </div>
            </div>`).join('');
    };

    const loadAppointments = async () => {
        const list = document.getElementById('doctorAppointmentsList');
        try {
            const data = await api('/api/doctor/appointments');
            allAppointments = data.appointments || data.data || [];
            renderAppointments();
        } catch (err) {
            list.innerHTML = `<div class="rounded-2xl bg-rose-50 p-4 text-xs font-bold text-rose-600">${escapeHtml(err.message)}</div>`;
        }
    };

    window.updateApptStatus = async (id, status) => {
        const result = await Swal.fire({
            title: `Mark appointment as ${status}?`,
            icon: status === 'cancelled' ? 'warning' : 'question',
            showCancelButton: true,
            confirmButtonColor: status === 'cancelled' ? '#e11d48' : '#4f46e5',
            cancelButtonColor: '#64748b',
            confirmButtonText: `Yes, ${status}`,
        });
        if (!result.isConfirmed) return;

        try {
            await api(`/api/doctor/appointments/${id}/status`, {
                method: 'PATCH',
                body: JSON.stringify({ status }),
            });
            showToast(`Appointment ${status}!`);
            await loadAppointments();
        } catch (err) {
            showToast(err.message, true);
        }
    };

    document.querySelectorAll('.appt-filter').forEach((btn) => {
        btn.addEventListener('click', () => {
            apptFilter = btn.dataset.status;
            document.querySelectorAll('.appt-filter').forEach((b) => {
                b.className = 'appt-filter rounded-xl border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-bold text-slate-600';
            });
            btn.className = 'appt-filter rounded-xl bg-indigo-600 px-3.5 py-1.5 text-xs font-bold text-white';
            renderAppointments();
        });
    });

    const init = async () => {
        const ctx = await loadDoctorContext();
        if (!ctx.approved) {
            document.getElementById('doctorAppointmentsList').innerHTML =
                '<div class="rounded-3xl border border-amber-200 bg-amber-50 p-6 text-xs font-bold text-amber-800">Appointments unlock automatically once Admin approves your license.</div>';
            return;
        }
        await loadAppointments();
    };

    init();
})();