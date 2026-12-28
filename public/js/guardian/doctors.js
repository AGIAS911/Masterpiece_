(function () {
    const app = window.GuardianApp;
    if (!app) return;

    const { api, showToast, escapeHtml, urls } = app;

    let allDoctors = [];
    let dependents = [];
    let careSubscriptions = [];
    let selectedDoctor = null;

    const profileModal = document.getElementById('doctorProfileModal');
    const toggleProfileModal = (show) => {
        profileModal.classList.toggle('hidden', !show);
        profileModal.classList.toggle('flex', show);
    };

    const STATUS_META = {
        pending_review: { label: 'Pending Doctor Review', cls: 'bg-amber-100 text-amber-800' },
        approved_unpaid: { label: 'Approved — Ready to Pay', cls: 'bg-indigo-100 text-indigo-700' },
        active: { label: 'Active Care Plan', cls: 'bg-emerald-100 text-emerald-700' },
        rejected: { label: 'Declined by Doctor', cls: 'bg-rose-100 text-rose-700' },
        cancelled: { label: 'Cancelled', cls: 'bg-slate-200 text-slate-600' },
        expired: { label: 'Expired', cls: 'bg-slate-200 text-slate-600' },
    };

    const renderCareSubscriptions = () => {
        const list = document.getElementById('careSubsList');
        if (!careSubscriptions.length) {
            list.innerHTML = `<p class="rounded-2xl bg-slate-50 py-4 text-center text-xs font-semibold text-slate-400">
                You haven't requested a monthly care subscription with any doctor yet.
            </p>`;
            return;
        }

        list.innerHTML = careSubscriptions.map((sub) => {
            const meta = STATUS_META[sub.status] || { label: sub.status, cls: 'bg-slate-100 text-slate-700' };
            const kidsNames = (sub.patients || []).map((p) => p.user?.name || 'Child').join(', ');
            const hasDiscount = Number(sub.discount_amount || 0) > 0;
            const canCancel = ['pending_review', 'approved_unpaid', 'active'].includes(sub.status);

            return `
                <div class="flex flex-col justify-between gap-3 rounded-2xl border border-slate-200 bg-slate-50/70 p-4 sm:flex-row sm:items-center">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="text-sm font-extrabold text-slate-900">Dr. ${escapeHtml(sub.doctor?.user?.name || 'Specialist')}</p>
                            <span class="rounded-full px-2.5 py-0.5 text-[10px] font-extrabold ${meta.cls}">${meta.label}</span>
                        </div>
                        <p class="text-xs font-semibold text-slate-600">
                            Children (${sub.children_count}): <span class="text-slate-900">${escapeHtml(kidsNames)}</span>
                        </p>
                        <p class="text-xs font-bold text-indigo-700">
                            ${hasDiscount ? `<span class="mr-1.5 text-slate-400 line-through">${sub.subtotal_amount} JOD</span>` : ''}
                            ${sub.final_amount} JOD / month
                            ${hasDiscount ? `<span class="ml-1 rounded-md bg-emerald-100 px-1.5 py-0.5 text-[10px] text-emerald-700">-${sub.discount_amount} JOD Doctor Discount</span>` : ''}
                        </p>
                        ${sub.doctor_note ? `<p class="text-xs text-slate-500">Doctor note: ${escapeHtml(sub.doctor_note)}</p>` : ''}
                        ${sub.ends_at && sub.status === 'active' ? `<p class="text-[11px] font-semibold text-emerald-700">Active until ${escapeHtml(String(sub.ends_at).slice(0, 10))}</p>` : ''}
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        ${sub.status === 'approved_unpaid' ? `
                            <button type="button" onclick="payCareSubscription(${sub.id}, this)"
                                class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-extrabold text-white shadow-sm hover:bg-indigo-700 disabled:opacity-60">
                                Pay ${sub.final_amount} JOD (Stripe)
                            </button>` : ''}
                        ${canCancel ? `
                            <button type="button" onclick="cancelCareSubscription(${sub.id}, '${sub.status}', this)"
                                class="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2 text-xs font-extrabold text-rose-600 hover:bg-rose-100 disabled:opacity-60">
                                ${sub.status === 'active' ? 'Cancel Subscription' : 'Cancel Request'}
                            </button>` : ''}
                    </div>
                </div>`;
        }).join('');
    };

    const renderDoctors = (list) => {
        const grid = document.getElementById('doctorsGrid');
        if (!list.length) {
            grid.innerHTML = `<div class="col-span-full rounded-3xl border border-dashed border-slate-200 bg-white p-8 text-center text-sm text-slate-400">No approved doctors available yet.</div>`;
            return;
        }

        grid.innerHTML = list.map((d) => {
            const fee = Number(d.monthly_care_fee || 0);
            return `
                <div class="flex flex-col justify-between rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm transition hover:shadow-md">
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h3 class="text-base font-extrabold text-slate-900">Dr. ${escapeHtml(d.user?.name || 'Specialist')}</h3>
                                <p class="text-xs font-bold text-indigo-600">${escapeHtml(d.specialization || 'Pediatric Diabetes')}</p>
                            </div>
                            <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-[11px] font-bold text-slate-600">${d.experience_years ?? 0} yrs</span>
                        </div>
                        <p class="mt-3 line-clamp-2 text-xs text-slate-500">${escapeHtml(d.bio || 'Specialized in pediatric diabetes follow-up and personalized treatment plans.')}</p>
                        <div class="mt-4 flex flex-wrap gap-2 text-[11px] font-bold">
                            <span class="rounded-lg bg-indigo-50 px-2.5 py-1 text-indigo-700">
                                ${fee > 0 ? `Monthly Care: ${fee} JOD / child` : 'Monthly fee not set yet'}
                            </span>
                            <span class="rounded-lg bg-slate-100 px-2.5 py-1 capitalize text-slate-600">
                                ${escapeHtml(String(d.consultation_mode || 'both').replace('_', ' '))}
                            </span>
                        </div>
                    </div>
                    <button type="button" onclick="openDoctorProfile(${d.id})"
                        class="mt-5 w-full rounded-xl bg-indigo-600 py-2.5 text-xs font-extrabold text-white transition hover:bg-indigo-700">
                        View Profile &amp; Request Care
                    </button>
                </div>`;
        }).join('');
    };

    const updateCareEstimate = () => {
        if (!selectedDoctor) return;
        const fee = Number(selectedDoctor.monthly_care_fee || 0);
        const checked = document.querySelectorAll('#careChildrenCheckboxes input[type="checkbox"]:checked');
        const count = checked.length;
        const total = (fee * count).toFixed(2).replace(/\.00$/, '');

        document.getElementById('carePriceBreakdown').textContent =
            count > 0 ? `${count} ${count === 1 ? 'child' : 'children'} × ${fee} JOD` : 'Select at least 1 child';
        document.getElementById('careEstimatedTotal').textContent = `${total} JOD / mo`;
    };

    window.openDoctorProfile = (doctorId) => {
        const doc = allDoctors.find((d) => d.id === doctorId);
        if (!doc) return;

        if (!dependents.length) {
            showToast('Please add a child profile first before requesting doctor care.', true);
            window.location.href = urls.dashboard;
            return;
        }

        selectedDoctor = doc;
        const fee = Number(doc.monthly_care_fee || 0);

        document.getElementById('careDoctorId').value = doc.id;
        document.getElementById('profileDocName').textContent = `Dr. ${doc.user?.name || 'Specialist'}`;
        document.getElementById('profileDocSpec').textContent = doc.specialization || 'Pediatric Diabetes';
        document.getElementById('profileDocExp').textContent = `${doc.experience_years ?? 0} years`;
        document.getElementById('profileDocMode').textContent = String(doc.consultation_mode || 'both').replace('_', ' ');
        document.getElementById('profileDocFee').textContent = fee > 0 ? `${fee} JOD` : 'Not set';
        document.getElementById('profileDocBio').textContent = doc.bio || 'No biography provided yet.';
        document.getElementById('profileDocAddress').textContent = doc.clinic_address ? `Clinic: ${doc.clinic_address}` : '';
        document.getElementById('careGuardianNote').value = '';
        document.getElementById('careRequestError').classList.add('hidden');

        const box = document.getElementById('careChildrenCheckboxes');
        box.innerHTML = dependents.map((c) => `
            <label class="flex cursor-pointer items-center gap-2.5 rounded-2xl border border-slate-200 bg-white px-3.5 py-2.5 hover:border-indigo-400">
                <input type="checkbox" name="patient_ids[]" value="${c.id}" checked
                    class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                <div>
                    <p class="text-xs font-extrabold text-slate-900">${escapeHtml(c.user?.name || 'Child')}</p>
                    <p class="text-[11px] font-semibold uppercase text-slate-500">${escapeHtml(c.diabetes_type || 'diabetes')}</p>
                </div>
            </label>`).join('');

        box.querySelectorAll('input[type="checkbox"]').forEach((cb) => {
            cb.addEventListener('change', updateCareEstimate);
        });

        const submitBtn = document.getElementById('submitCareRequestBtn');
        submitBtn.disabled = fee <= 0;
        submitBtn.textContent = fee > 0 ? 'Send Care Request' : 'Doctor Fee Not Set';

        updateCareEstimate();
        toggleProfileModal(true);
    };

    window.cancelCareSubscription = async (id, status, btnEl) => {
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
            await loadCareSubscriptions();
        } catch (err) {
            showToast(err.message, true);
            if (btnEl) btnEl.disabled = false;
        }
    };

    window.payCareSubscription = async () => {
        showToast('Stripe checkout for doctor care will be enabled in the next step.');
    };

    document.getElementById('closeProfileModalBtn').onclick = () => toggleProfileModal(false);
    document.getElementById('cancelProfileModalBtn').onclick = () => toggleProfileModal(false);

    document.getElementById('doctorSearch').addEventListener('input', (e) => {
        const q = e.target.value.toLowerCase();
        renderDoctors(allDoctors.filter((d) =>
            (d.user?.name || '').toLowerCase().includes(q) ||
            (d.specialization || '').toLowerCase().includes(q)
        ));
    });

    document.getElementById('careRequestForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const errBox = document.getElementById('careRequestError');
        const btn = document.getElementById('submitCareRequestBtn');
        errBox.classList.add('hidden');

        const patientIds = Array.from(
            document.querySelectorAll('#careChildrenCheckboxes input[type="checkbox"]:checked')
        ).map((el) => Number(el.value));

        if (!patientIds.length) {
            errBox.textContent = 'Please select at least one child.';
            errBox.classList.remove('hidden');
            return;
        }

        btn.disabled = true;
        btn.textContent = 'Sending Request...';

        try {
            const res = await api('/api/guardian/care-subscriptions', {
                method: 'POST',
                body: JSON.stringify({
                    doctor_id: Number(document.getElementById('careDoctorId').value),
                    patient_ids: patientIds,
                    guardian_note: document.getElementById('careGuardianNote').value.trim() || null,
                }),
            });

            toggleProfileModal(false);
            showToast(res.message || 'Care request sent!');
            await loadCareSubscriptions();
        } catch (err) {
            errBox.textContent = err.message;
            errBox.classList.remove('hidden');
        } finally {
            btn.disabled = false;
            btn.textContent = 'Send Care Request';
        }
    });

    const loadCareSubscriptions = async () => {
        try {
            const res = await api('/api/guardian/care-subscriptions');
            careSubscriptions = res.care_subscriptions || [];
            renderCareSubscriptions();
        } catch (err) {
            document.getElementById('careSubsList').innerHTML =
                `<p class="text-xs font-semibold text-rose-500">${escapeHtml(err.message)}</p>`;
        }
    };

    document.getElementById('refreshCareSubsBtn')?.addEventListener('click', loadCareSubscriptions);

    const init = async () => {
        try {
            const [doctorsRes, depsRes, careRes] = await Promise.all([
                api('/api/doctors'),
                api('/api/guardian/dependents'),
                api('/api/guardian/care-subscriptions'),
            ]);
            allDoctors = doctorsRes.doctors || doctorsRes.data || [];
            dependents = depsRes.dependents || [];
            careSubscriptions = careRes.care_subscriptions || [];
            renderDoctors(allDoctors);
            renderCareSubscriptions();
        } catch (err) {
            document.getElementById('doctorsGrid').innerHTML =
                `<div class="col-span-full rounded-2xl bg-rose-50 p-4 text-xs font-bold text-rose-600">${escapeHtml(err.message)}</div>`;
        }
    };

    init();
})();