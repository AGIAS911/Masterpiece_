(function () {
    const app = window.GuardianApp;
    if (!app) return;

    const { api, showToast, escapeHtml, formatDoctorName, formatDate, formatTime, syncDoctorsNav, urls } = app;

    const DAY_NAMES = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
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

    window.switchDocTab = (tabName) => {
        document.querySelectorAll('.doc-panel').forEach((p) => p.classList.add('hidden'));
        document.getElementById(`doc-panel-${tabName}`)?.classList.remove('hidden');

        document.querySelectorAll('.doc-tab-btn').forEach((b) => {
            const active = b.dataset.docTab === tabName;
            b.className = active
                ? 'doc-tab-btn inline-flex items-center gap-1.5 rounded-xl bg-white px-3.5 py-2 text-xs font-extrabold text-indigo-700 shadow-sm'
                : 'doc-tab-btn inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 text-xs font-bold text-slate-600 transition hover:text-indigo-700';
        });
    };

    document.querySelectorAll('.doc-tab-btn').forEach((btn) => {
        btn.addEventListener('click', () => window.switchDocTab(btn.dataset.docTab));
    });

    const renderMyDoctors = () => {
        const list = document.getElementById('myDoctorsList');
        const activeSubs = careSubscriptions.filter((s) => s.status === 'active');

        const myBadge = document.getElementById('tabMyCount');
        if (myBadge) {
            myBadge.textContent = String(activeSubs.length);
            myBadge.classList.toggle('hidden', activeSubs.length === 0);
        }

        const titleEl = document.getElementById('doctorsPageTitle');
        if (titleEl) {
            titleEl.textContent = activeSubs.length > 0 ? 'My Care Doctor' : 'Pediatric Specialists';
        }

        if (!activeSubs.length) {
            list.innerHTML = `
                <div class="col-span-full rounded-3xl border border-dashed border-slate-200 bg-white p-10 text-center">
                    <p class="text-sm font-extrabold text-slate-700">No active doctor subscription yet</p>
                    <p class="mt-1 text-xs text-slate-500">Check your Care Requests tab if a doctor approved your request, or browse specialists to start.</p>
                    <div class="mt-4 flex justify-center gap-2">
                        <button type="button" onclick="switchDocTab('requests')"
                            class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50">
                            View Requests
                        </button>
                        <button type="button" onclick="switchDocTab('browse')"
                            class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-extrabold text-white hover:bg-indigo-700">
                            Browse Doctors
                        </button>
                    </div>
                </div>`;
            return;
        }

        list.innerHTML = activeSubs.map((sub) => {
            const doc = sub.doctor || {};
            const docUser = doc.user || {};
            const phone = docUser.phone_number || '';
            const email = docUser.email || '';
            const schedules = Array.isArray(doc.schedules) ? doc.schedules : [];
            const kidsNames = (sub.patients || []).map((p) => p.user?.name || 'Child').join(', ');
            const startsDate = formatDate(sub.starts_at);
            const endsDate = formatDate(sub.ends_at);
            const modeLabel = String(doc.consultation_mode || 'both').replace('_', ' ');

            const schedulesHtml = schedules.length
                ? `<div class="mt-3 border-t border-slate-100 pt-3">
                    <p class="text-[11px] font-extrabold uppercase tracking-wide text-slate-400">Weekly Clinic &amp; Follow-up Hours</p>
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        ${schedules.map((s) => `
                            <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-[11px] font-bold text-slate-700">
                                ${DAY_NAMES[s.day_of_week] ?? 'Day'}: ${escapeHtml(formatTime(s.start_time))} – ${escapeHtml(formatTime(s.end_time))}
                            </span>`).join('')}
                    </div>
                   </div>`
                : '';

            return `
                <div class="col-span-full flex flex-col justify-between overflow-hidden rounded-3xl border-2 border-emerald-200 bg-white shadow-sm">
                    <div class="bg-gradient-to-r from-indigo-600 via-indigo-700 to-cyan-600 p-5 text-white">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded-full bg-emerald-400/25 px-2.5 py-0.5 text-[10px] font-extrabold uppercase text-emerald-100">Active Monthly Care</span>
                                    <span class="rounded-full bg-white/15 px-2.5 py-0.5 text-[10px] font-bold">${doc.experience_years ?? 0} yrs experience</span>
                                    <span class="rounded-full bg-white/15 px-2.5 py-0.5 text-[10px] font-bold capitalize">${escapeHtml(modeLabel)}</span>
                                </div>
                                <h3 class="mt-2 text-xl font-extrabold">${escapeHtml(formatDoctorName(docUser.name))}</h3>
                                <p class="text-xs font-semibold text-indigo-100">${escapeHtml(doc.specialization || 'Pediatric Diabetes')}</p>
                            </div>
                            <div class="rounded-2xl bg-white/15 px-4 py-2 text-right backdrop-blur-sm">
                                <p class="text-[10px] font-bold uppercase text-indigo-100">Monthly Plan</p>
                                <p class="text-lg font-extrabold">${sub.final_amount} JOD <span class="text-xs font-medium">/ mo</span></p>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-4 p-5">
                        ${doc.bio ? `
                            <div class="rounded-2xl border border-slate-100 bg-slate-50/70 p-3.5">
                                <p class="text-[11px] font-extrabold uppercase tracking-wide text-slate-400">About the Doctor</p>
                                <p class="mt-1 text-xs leading-relaxed text-slate-700">${escapeHtml(doc.bio)}</p>
                            </div>` : ''}

                        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                            <div class="rounded-2xl bg-slate-50 p-3.5">
                                <p class="text-[10px] font-bold uppercase text-slate-400">Phone Number</p>
                                ${phone
                                    ? `<a href="tel:${escapeHtml(phone)}" class="mt-1 block text-xs font-extrabold text-indigo-700 hover:underline">${escapeHtml(phone)}</a>`
                                    : '<p class="mt-1 text-xs font-bold text-slate-400">Not listed</p>'}
                            </div>
                            <div class="rounded-2xl bg-slate-50 p-3.5">
                                <p class="text-[10px] font-bold uppercase text-slate-400">Email</p>
                                ${email
                                    ? `<a href="mailto:${escapeHtml(email)}" class="mt-1 block truncate text-xs font-bold text-slate-800 hover:text-indigo-700">${escapeHtml(email)}</a>`
                                    : '<p class="mt-1 text-xs font-bold text-slate-400">Not listed</p>'}
                            </div>
                            <div class="rounded-2xl bg-slate-50 p-3.5">
                                <p class="text-[10px] font-bold uppercase text-slate-400">Clinic Address</p>
                                <p class="mt-1 text-xs font-bold text-slate-800">${escapeHtml(doc.clinic_address || 'Online follow-up')}</p>
                            </div>
                            <div class="rounded-2xl bg-slate-50 p-3.5">
                                <p class="text-[10px] font-bold uppercase text-slate-400">Visit Fees</p>
                                <p class="mt-1 text-xs font-bold text-slate-800">Online: ${doc.online_fee ?? 0} JOD · Clinic: ${doc.clinic_fee ?? 0} JOD</p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 rounded-2xl border border-emerald-100 bg-emerald-50/50 px-4 py-3 text-xs">
                            <p class="font-semibold text-slate-700">
                                Covered Children (${sub.children_count}): <span class="font-extrabold text-slate-900">${escapeHtml(kidsNames)}</span>
                            </p>
                            <p class="font-semibold text-emerald-700">
                                Period: <span class="font-extrabold">${escapeHtml(startsDate)}</span> → <span class="font-extrabold">${escapeHtml(endsDate)}</span>
                            </p>
                        </div>

                        ${schedulesHtml}

                        <div class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 pt-4">
                            ${phone
                                ? `<a href="tel:${escapeHtml(phone)}" class="rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-extrabold text-white shadow-sm transition hover:bg-emerald-700">Call Doctor</a>`
                                : ''}
                            <a href="${urls.dashboard}"
                                class="rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-2.5 text-xs font-extrabold text-indigo-700 transition hover:bg-indigo-100">
                                View Treatment Plans
                            </a>
                            <a href="${urls.plans}"
                                class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-700 transition hover:bg-slate-50">
                                Manage Subscription
                            </a>
                            <button type="button" onclick="cancelCareSubscription(${sub.id}, 'active', this)"
                                class="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-extrabold text-rose-600 hover:bg-rose-100 disabled:opacity-60">
                                Cancel Care
                            </button>
                        </div>
                    </div>
                </div>`;
        }).join('');
    };

    const renderCareRequests = () => {
        const list = document.getElementById('careRequestsList');
        const requestItems = careSubscriptions.filter((s) => s.status !== 'active');
        const openCount = careSubscriptions.filter((s) => ['pending_review', 'approved_unpaid'].includes(s.status)).length;

        const reqBadge = document.getElementById('tabReqCount');
        if (reqBadge) {
            reqBadge.textContent = String(openCount);
            reqBadge.classList.toggle('hidden', openCount === 0);
        }

        if (!requestItems.length) {
            list.innerHTML = `<p class="rounded-2xl bg-slate-50 py-6 text-center text-xs font-semibold text-slate-400">
                No pending or past care requests.
            </p>`;
            return;
        }

        list.innerHTML = requestItems.map((sub) => {
            const meta = STATUS_META[sub.status] || { label: sub.status, cls: 'bg-slate-100 text-slate-700' };
            const kidsNames = (sub.patients || []).map((p) => p.user?.name || 'Child').join(', ');
            const hasDiscount = Number(sub.discount_amount || 0) > 0;
            const canCancel = ['pending_review', 'approved_unpaid'].includes(sub.status);
            const phone = sub.doctor?.user?.phone_number || '';

            return `
                <div class="flex flex-col justify-between gap-3 rounded-2xl border border-slate-200 bg-slate-50/70 p-4 sm:flex-row sm:items-center">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="text-sm font-extrabold text-slate-900">${escapeHtml(formatDoctorName(sub.doctor?.user?.name))}</p>
                            <span class="rounded-full px-2.5 py-0.5 text-[10px] font-extrabold ${meta.cls}">${meta.label}</span>
                        </div>
                        <p class="text-xs font-semibold text-slate-600">
                            Children (${sub.children_count}): <span class="text-slate-900">${escapeHtml(kidsNames)}</span>
                            ${phone ? ` · Phone: <a href="tel:${escapeHtml(phone)}" class="font-bold text-indigo-600 hover:underline">${escapeHtml(phone)}</a>` : ''}
                        </p>
                        <p class="text-xs font-bold text-indigo-700">
                            ${hasDiscount ? `<span class="mr-1.5 text-slate-400 line-through">${sub.subtotal_amount} JOD</span>` : ''}
                            ${sub.final_amount} JOD / month
                            ${hasDiscount ? `<span class="ml-1 rounded-md bg-emerald-100 px-1.5 py-0.5 text-[10px] text-emerald-700">-${sub.discount_amount} JOD Doctor Discount</span>` : ''}
                        </p>
                        ${sub.doctor_note ? `<p class="text-xs text-slate-500">Doctor note: ${escapeHtml(sub.doctor_note)}</p>` : ''}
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
                                Cancel Request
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

        const activeDoctorIds = new Set(
            careSubscriptions.filter((s) => s.status === 'active').map((s) => s.doctor_id)
        );

        grid.innerHTML = list.map((d) => {
            const fee = Number(d.monthly_care_fee || 0);
            const isActiveDoc = activeDoctorIds.has(d.id);

            return `
                <div class="flex flex-col justify-between rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm transition hover:shadow-md">
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h3 class="text-base font-extrabold text-slate-900">${escapeHtml(formatDoctorName(d.user?.name))}</h3>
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
                            ${isActiveDoc ? '<span class="rounded-lg bg-emerald-100 px-2.5 py-1 text-emerald-700">Active Doctor</span>' : ''}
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
        document.getElementById('profileDocName').textContent = formatDoctorName(doc.user?.name);
        document.getElementById('profileDocSpec').textContent = doc.specialization || 'Pediatric Diabetes';
        document.getElementById('profileDocExp').textContent = `${doc.experience_years ?? 0} years`;
        document.getElementById('profileDocMode').textContent = String(doc.consultation_mode || 'both').replace('_', ' ');
        document.getElementById('profileDocFee').textContent = fee > 0 ? `${fee} JOD` : 'Not set';
        document.getElementById('profileDocBio').textContent = doc.bio || 'No biography provided yet.';

        const extraDetails = [
            doc.clinic_address ? `Clinic: ${doc.clinic_address}` : null,
            doc.user?.phone_number ? `Phone: ${doc.user.phone_number}` : null,
            `Online visit: ${doc.online_fee ?? 0} JOD · Clinic visit: ${doc.clinic_fee ?? 0} JOD`,
        ].filter(Boolean).join(' · ');
        document.getElementById('profileDocAddress').textContent = extraDetails;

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

    window.payCareSubscription = async (id, btnEl) => {
        if (btnEl) {
            btnEl.disabled = true;
            btnEl.textContent = 'Redirecting to Stripe...';
        }
        try {
            const res = await api(`/api/guardian/care-subscriptions/${id}/stripe/checkout`, {
                method: 'POST',
                body: JSON.stringify({ return_to: 'doctors' }),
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
            window.switchDocTab('requests');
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
            syncDoctorsNav(careSubscriptions);
            renderMyDoctors();
            renderCareRequests();
            renderDoctors(allDoctors);
        } catch (err) {
            document.getElementById('careRequestsList').innerHTML =
                `<p class="text-xs font-semibold text-rose-500">${escapeHtml(err.message)}</p>`;
        }
    };

    document.getElementById('refreshCareSubsBtn')?.addEventListener('click', loadCareSubscriptions);

    const pickDefaultTab = () => {
        const hasActive = careSubscriptions.some((s) => s.status === 'active');
        const hasOpenReq = careSubscriptions.some((s) => ['approved_unpaid', 'pending_review'].includes(s.status));

        if (hasActive) {
            window.switchDocTab('my');
        } else if (hasOpenReq) {
            window.switchDocTab('requests');
        } else {
            window.switchDocTab('browse');
        }
    };

    const init = async () => {
        const urlParams = new URLSearchParams(window.location.search);
        const careSessionId = urlParams.get('care_stripe_session_id');

        if (careSessionId) {
            try {
                const verifyRes = await api('/api/guardian/care-subscriptions/stripe/verify', {
                    method: 'POST',
                    body: JSON.stringify({ session_id: careSessionId }),
                });
                showToast(verifyRes.message || 'Doctor care subscription activated!');
            } catch (err) {
                showToast(err.message, true);
            }
            window.history.replaceState({}, '', urls.doctors);
        } else if (urlParams.get('care_stripe_canceled')) {
            showToast('Doctor Stripe checkout was canceled.', true);
            window.history.replaceState({}, '', urls.doctors);
        }

        try {
            const [doctorsRes, depsRes, careRes] = await Promise.all([
                api('/api/doctors'),
                api('/api/guardian/dependents'),
                api('/api/guardian/care-subscriptions'),
            ]);
            allDoctors = doctorsRes.doctors || doctorsRes.data || [];
            dependents = depsRes.dependents || [];
            careSubscriptions = careRes.care_subscriptions || [];

            syncDoctorsNav(careSubscriptions);
            renderMyDoctors();
            renderCareRequests();
            renderDoctors(allDoctors);
            pickDefaultTab();
        } catch (err) {
            document.getElementById('doctorsGrid').innerHTML =
                `<div class="col-span-full rounded-2xl bg-rose-50 p-4 text-xs font-bold text-rose-600">${escapeHtml(err.message)}</div>`;
        }
    };

    init();
})();