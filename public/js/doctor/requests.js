(function () {
    const app = window.DoctorApp;
    if (!app) return;

    const { api, showToast, escapeHtml, formatDate, loadDoctorContext } = app;
    let allRequests = [];
    let activeFilter = 'all';
    let currentPreviewSub = null;

    const STATUS_META = {
        pending_review: { label: 'Pending Review', cls: 'bg-amber-100 text-amber-800' },
        approved_unpaid: { label: 'Awaiting Stripe Payment', cls: 'bg-indigo-100 text-indigo-700' },
        active: { label: 'Active Care', cls: 'bg-emerald-100 text-emerald-700' },
        rejected: { label: 'Declined', cls: 'bg-rose-100 text-rose-700' },
        cancelled: { label: 'Cancelled', cls: 'bg-slate-200 text-slate-600' },
        expired: { label: 'Expired', cls: 'bg-slate-200 text-slate-600' },
    };

    const modal = document.getElementById('reviewRequestModal');
    const toggleModal = (show) => {
        modal.classList.toggle('hidden', !show);
        modal.classList.toggle('flex', show);
    };

    const updateFinalCalculation = () => {
        if (!currentPreviewSub) return;
        const subtotal = Number(currentPreviewSub.subtotal_amount || 0);
        const input = document.getElementById('reviewDiscountInput');
        let discount = Math.max(0, Number(input.value || 0));
        if (discount > subtotal) {
            discount = subtotal;
            input.value = String(subtotal);
        }
        const finalVal = Math.max(0, subtotal - discount);
        document.getElementById('reviewSubtotalText').textContent = `${subtotal.toFixed(2).replace(/\.00$/, '')} JOD`;
        document.getElementById('reviewFinalText').textContent = `${finalVal.toFixed(2).replace(/\.00$/, '')} JOD`;

        const approveBtn = document.getElementById('approveRequestBtn');
        approveBtn.textContent = finalVal <= 0
            ? 'Approve & Activate Free Care'
            : `Approve (${finalVal.toFixed(2).replace(/\.00$/, '')} JOD via Stripe)`;
    };

    const renderRequests = () => {
        const list = document.getElementById('careRequestsList');
        const filtered = activeFilter === 'all'
            ? allRequests
            : allRequests.filter((r) => r.status === activeFilter);

        if (!filtered.length) {
            list.innerHTML = `<div class="rounded-3xl border border-dashed border-slate-200 bg-white p-8 text-center text-sm text-slate-400">
                No care requests found in this category.
            </div>`;
            return;
        }

        list.innerHTML = filtered.map((req) => {
            const meta = STATUS_META[req.status] || { label: req.status, cls: 'bg-slate-100 text-slate-600' };
            const kidsNames = (req.patients || []).map((p) => p.user?.name || 'Child').join(', ');
            const hasDiscount = Number(req.discount_amount || 0) > 0;

            return `
                <div class="flex flex-col justify-between gap-4 rounded-3xl border border-slate-200/80 bg-white p-5 shadow-sm sm:flex-row sm:items-center">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-base font-extrabold text-slate-900">Parent: ${escapeHtml(req.guardian?.name || 'Guardian')}</h3>
                            ${req.guardian?.phone_number ? `<p class="text-xs font-semibold text-slate-500">Phone: <a href="tel:${escapeHtml(req.guardian.phone_number)}" class="font-bold text-indigo-600 hover:underline">${escapeHtml(req.guardian.phone_number)}</a></p>` : ''}
                            <span class="rounded-full px-2.5 py-0.5 text-[11px] font-extrabold ${meta.cls}">${meta.label}</span>
                        </div>
                        <p class="text-xs font-semibold text-slate-600">
                            Children (${req.children_count}): <span class="text-slate-900">${escapeHtml(kidsNames)}</span>
                        </p>
                        <p class="text-xs font-bold text-indigo-700">
                            ${hasDiscount ? `<span class="mr-1.5 text-slate-400 line-through">${req.subtotal_amount} JOD</span>` : ''}
                            ${req.final_amount} JOD / month
                            ${hasDiscount ? `<span class="ml-1 rounded-md bg-emerald-100 px-1.5 py-0.5 text-[10px] text-emerald-700">-${req.discount_amount} JOD Discount</span>` : ''}
                        </p>
                        ${req.guardian_note ? `<p class="text-xs text-slate-500">Parent note: ${escapeHtml(req.guardian_note)}</p>` : ''}
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="button" onclick="openCareRequestPreview(${req.id})"
                            class="rounded-xl px-4 py-2.5 text-xs font-extrabold transition ${req.status === 'pending_review'
                    ? 'bg-indigo-600 text-white shadow-sm hover:bg-indigo-700'
                    : 'border border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100'
                }">
                            ${req.status === 'pending_review' ? 'Preview & Review' : 'View Details'}
                        </button>
                    </div>
                </div>`;
        }).join('');
    };

    const loadRequests = async () => {
        const list = document.getElementById('careRequestsList');
        try {
            const data = await api('/api/doctor/care-requests');
            allRequests = data.care_requests || [];
            const navBadge = document.getElementById('navPendingRequestsBadge');
            if (navBadge) {
                const count = data.pending_count ?? 0;
                navBadge.textContent = String(count);
                navBadge.classList.toggle('hidden', count <= 0);
            }
            renderRequests();
        } catch (err) {
            list.innerHTML = `<div class="rounded-2xl bg-rose-50 p-4 text-xs font-bold text-rose-600">${escapeHtml(err.message)}</div>`;
        }
    };

    window.openCareRequestPreview = async (id) => {
        const container = document.getElementById('previewChildrenContainer');
        const decisionForm = document.getElementById('reviewDecisionForm');
        const noteBox = document.getElementById('previewGuardianNote');

        container.innerHTML = '<p class="py-6 text-center text-xs text-slate-400">Loading child clinical preview...</p>';
        decisionForm.classList.add('hidden');
        noteBox.classList.add('hidden');
        toggleModal(true);

        try {
            const data = await api(`/api/doctor/care-requests/${id}/preview`);
            const req = data.care_request;
            const children = data.children_preview || [];
            currentPreviewSub = req;

            document.getElementById('previewModalTitle').textContent = `Request from ${req.guardian?.name || 'Parent'}`;
            document.getElementById('previewModalMeta').textContent =
                `${req.children_count} ${req.children_count === 1 ? 'child' : 'children'} · ${req.unit_monthly_fee} JOD / child · Status: ${req.status.replace('_', ' ')}`;

            if (req.guardian_note) {
                noteBox.textContent = `Parent Note: ${req.guardian_note}`;
                noteBox.classList.remove('hidden');
            }

            container.innerHTML = children.map((child) => {
                const glucoseRows = (child.recent_glucose || []).map((g) => `
                    <div class="flex items-center justify-between text-[11px] py-1">
                        <span class="font-bold ${g.reading_value < 70 || g.reading_value > 250 ? 'text-rose-600' : 'text-slate-800'}">${g.reading_value} mg/dL</span>
                        <span class="text-slate-500">${escapeHtml(g.measurement_time || '')} · ${escapeHtml(ins.logged_date || '')}</span>
                    </div>`).join('') || '<p class="text-[11px] text-slate-400">No glucose readings yet.</p>';

                const insulinRows = (child.recent_insulin || []).map((ins) => `
                    <div class="flex items-center justify-between text-[11px] py-1">
                        <span class="font-bold text-cyan-700">${ins.units}u (${escapeHtml(ins.insulin_type)})</span>
                        <span class="text-slate-500">${escapeHtml(ins.logged_date || '')}</span>
                    </div>`).join('') || '<p class="text-[11px] text-slate-400">No insulin logs yet.</p>';

                const mealRows = (child.recent_meals || []).map((m) => `
                    <div class="flex items-center justify-between text-[11px] py-1">
                        <span class="truncate font-bold text-slate-700">${escapeHtml(m.food_name)}</span>
                        <span class="shrink-0 text-slate-500">${m.carbs_grams ?? 0}g carbs</span>
                    </div>`).join('') || '<p class="text-[11px] text-slate-400">No meal logs yet.</p>';

                return `
                    <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200/80 pb-2.5">
                            <div>
                                <p class="text-sm font-extrabold text-slate-900">
                                    ${escapeHtml(child.name)} ${child.age ? `(${child.age} yrs)` : ''}
                                </p>
                                <p class="text-[11px] font-bold uppercase text-indigo-600">
                                    ${escapeHtml(child.diabetes_type || 'diabetes')} · Regimen: ${escapeHtml((child.insulin_regimen || 'none').replace('_', ' '))}
                                </p>
                            </div>
                            <div class="flex flex-wrap gap-1.5 text-[11px] font-bold">
                                <span class="rounded-lg bg-white px-2.5 py-1 text-slate-700">HbA1c: ${child.hba1c_latest ?? '—'}%</span>
                                <span class="rounded-lg bg-white px-2.5 py-1 text-indigo-700">14d Avg: ${child.stats_14d?.avg_glucose ?? '—'} mg/dL</span>
                                <span class="rounded-lg ${child.stats_14d?.critical_count > 0 ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700'} px-2.5 py-1">
                                    Critical: ${child.stats_14d?.critical_count ?? 0}
                                </span>
                            </div>
                        </div>

                        <div class="grid gap-3 md:grid-cols-3">
                            <div class="rounded-xl bg-white p-3">
                                <p class="mb-1 text-[11px] font-extrabold text-indigo-700">Recent Glucose</p>
                                <div class="divide-y divide-slate-100">${glucoseRows}</div>
                            </div>
                            <div class="rounded-xl bg-white p-3">
                                <p class="mb-1 text-[11px] font-extrabold text-cyan-700">Recent Insulin</p>
                                <div class="divide-y divide-slate-100">${insulinRows}</div>
                            </div>
                            <div class="rounded-xl bg-white p-3">
                                <p class="mb-1 text-[11px] font-extrabold text-emerald-700">Recent Meals</p>
                                <div class="divide-y divide-slate-100">${mealRows}</div>
                            </div>
                        </div>
                    </div>`;
            }).join('');

            if (req.status === 'pending_review') {
                document.getElementById('reviewSubId').value = req.id;
                document.getElementById('reviewDiscountInput').value = '0';
                document.getElementById('reviewDiscountInput').max = String(req.subtotal_amount || 0);
                document.getElementById('reviewDoctorNote').value = '';
                updateFinalCalculation();
                decisionForm.classList.remove('hidden');
            }
        } catch (err) {
            container.innerHTML = `<p class="rounded-2xl bg-rose-50 p-4 text-xs font-bold text-rose-600">${escapeHtml(err.message)}</p>`;
        }
    };

    const submitReview = async (action) => {
        const id = document.getElementById('reviewSubId').value;
        const approveBtn = document.getElementById('approveRequestBtn');
        const rejectBtn = document.getElementById('rejectRequestBtn');

        approveBtn.disabled = true;
        rejectBtn.disabled = true;

        try {
            const res = await api(`/api/doctor/care-requests/${id}/review`, {
                method: 'POST',
                body: JSON.stringify({
                    action,
                    discount_amount: action === 'approve' ? Number(document.getElementById('reviewDiscountInput').value || 0) : 0,
                    doctor_note: document.getElementById('reviewDoctorNote').value.trim() || null,
                }),
            });

            toggleModal(false);
            showToast(res.message || 'Review saved.');
            await loadRequests();
        } catch (err) {
            showToast(err.message, true);
        } finally {
            approveBtn.disabled = false;
            rejectBtn.disabled = false;
        }
    };

    document.getElementById('reviewDiscountInput').addEventListener('input', updateFinalCalculation);
    document.getElementById('reviewDecisionForm').addEventListener('submit', (e) => {
        e.preventDefault();
        submitReview('approve');
    });
    document.getElementById('rejectRequestBtn').addEventListener('click', () => submitReview('reject'));
    document.getElementById('closeReviewModalBtn').onclick = () => toggleModal(false);
    document.getElementById('cancelReviewModalBtn').onclick = () => toggleModal(false);

    document.querySelectorAll('.req-filter').forEach((btn) => {
        btn.addEventListener('click', () => {
            activeFilter = btn.dataset.status;
            document.querySelectorAll('.req-filter').forEach((b) => {
                b.className = 'req-filter rounded-xl border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-bold text-slate-600';
            });
            btn.className = 'req-filter rounded-xl bg-indigo-600 px-3.5 py-1.5 text-xs font-bold text-white';
            renderRequests();
        });
    });

    const init = async () => {
        const ctx = await loadDoctorContext();
        if (!ctx.approved) {
            document.getElementById('careRequestsList').innerHTML =
                '<div class="rounded-3xl border border-amber-200 bg-amber-50 p-6 text-xs font-bold text-amber-800">Care requests unlock automatically once Admin approves your license.</div>';
            return;
        }
        await loadRequests();
    };

    init();
})();