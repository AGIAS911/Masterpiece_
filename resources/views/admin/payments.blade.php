@extends('admin.layouts.app')

@section('title', 'Payments & Subscriptions')
@section('page_title', 'Payments & Subscriptions')

@section('content')
    <style>
        .page-banner {
            background: linear-gradient(135deg, #0f172a 0%, #134e4a 100%);
            border-radius: 1rem;
            color: #ffffff;
            position: relative;
            overflow: hidden;
        }
        .page-banner::after {
            content: '';
            position: absolute;
            width: 220px;
            height: 220px;
            background: radial-gradient(circle, rgba(20, 184, 166, 0.25) 0%, rgba(20, 184, 166, 0) 70%);
            top: -70px;
            right: -30px;
            pointer-events: none;
        }
        .billing-tabs {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 0.85rem;
            padding: 0.35rem;
            display: inline-flex;
            gap: 0.35rem;
        }
        .billing-tabs .nav-link {
            border: none;
            border-radius: 0.65rem;
            color: #64748b;
            font-weight: 600;
            font-size: 0.875rem;
            padding: 0.55rem 1.15rem;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.15s ease;
        }
        .billing-tabs .nav-link:hover {
            color: #0f172a;
            background: #f8fafc;
        }
        .billing-tabs .nav-link.active {
            background: #0f172a;
            color: #ffffff;
        }
        .billing-tabs .nav-link.active .tab-count {
            background: rgba(255, 255, 255, 0.18);
            color: #ffffff;
        }
        .tab-count {
            background: #f1f5f9;
            color: #475569;
            font-size: 0.72rem;
            padding: 0.15rem 0.5rem;
            border-radius: 999px;
            font-weight: 600;
        }
        .filter-bar {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 1rem;
            padding: 1.1rem 1.35rem;
        }
        .status-pills .btn {
            border-radius: 999px;
            font-size: 0.8rem;
            font-weight: 500;
            padding: 0.35rem 0.9rem;
            border: 1px solid #e2e8f0;
            color: #475569;
            background: #f8fafc;
        }
        .status-pills .btn.active {
            background: #0f172a;
            color: #ffffff;
            border-color: #0f172a;
        }
        .panel-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 1rem;
            overflow: hidden;
        }
        .table-modern thead th {
            background-color: #f8fafc;
            color: #64748b;
            font-size: 0.72rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            border-bottom: 1px solid #e2e8f0;
            padding: 0.8rem 1.25rem;
        }
        .table-modern tbody td {
            padding: 0.95rem 1.25rem;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
        }
        .table-modern tbody tr:last-child td {
            border-bottom: none;
        }
        .avatar-circle {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
            font-weight: 700;
            flex-shrink: 0;
        }
        .status-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 6px;
        }
        .amount-cell {
            font-variant-numeric: tabular-nums;
        }
        .spin-icon {
            display: inline-block;
            animation: spin360 0.7s linear infinite;
        }
        @keyframes spin360 {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
    </style>

    <div class="page-banner p-4 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge bg-info bg-opacity-25 text-info border border-info border-opacity-25 rounded-pill px-3 py-1">
                    <i class="bi bi-wallet2 me-1"></i> Billing & Revenue
                </span>
                <span class="small text-white-50" id="activeSummaryBadge">0 records</span>
            </div>
            <h4 class="fw-bold mb-1">Payments & Subscriptions Ledger</h4>
            <p class="mb-0 text-white-50 small">Track Stripe platform subscriptions, appointment transactions, and active user plans.</p>
        </div>
        <button id="refreshBtn" class="btn btn-sm btn-light text-dark fw-semibold px-3 py-2 rounded-3" onclick="refreshActiveTab()">
            <i class="bi bi-arrow-clockwise me-1" id="refreshIcon"></i> Refresh
        </button>
    </div>

    <div class="mb-4">
        <ul class="nav billing-tabs" id="billingTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="paymentsTabBtn" data-bs-toggle="tab" data-bs-target="#paymentsPane" type="button" role="tab" onclick="switchTab('payments')">
                    <i class="bi bi-credit-card"></i>
                    <span>Payments</span>
                    <span class="tab-count" id="paymentsCountBadge">0</span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="subscriptionsTabBtn" data-bs-toggle="tab" data-bs-target="#subscriptionsPane" type="button" role="tab" onclick="switchTab('subscriptions')">
                    <i class="bi bi-arrow-repeat"></i>
                    <span>Subscriptions</span>
                    <span class="tab-count" id="subsCountBadge">0</span>
                </button>
            </li>
        </ul>
    </div>

    <div class="tab-content">
        <div class="tab-pane fade show active" id="paymentsPane" role="tabpanel">
            <div class="filter-bar mb-4">
                <div class="row g-3 align-items-center">
                    <div class="col-lg-4">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-light text-muted fw-medium">
                                <i class="bi bi-funnel me-1"></i> Type
                            </span>
                            <select id="paymentType" class="form-select" onchange="loadPayments(1)">
                                <option value="subscriptions">Platform Subscriptions</option>
                                <option value="appointments">Doctor Appointments</option>
                                <option value="all">All Payments</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <div class="status-pills d-flex flex-wrap gap-2" id="paymentStatusPills">
                            <button type="button" class="btn active" data-status="" onclick="selectPaymentStatus('', this)">All</button>
                            <button type="button" class="btn" data-status="paid" onclick="selectPaymentStatus('paid', this)">Paid</button>
                            <button type="button" class="btn" data-status="pending" onclick="selectPaymentStatus('pending', this)">Pending</button>
                            <button type="button" class="btn" data-status="failed" onclick="selectPaymentStatus('failed', this)">Failed</button>
                            <button type="button" class="btn" data-status="refunded" onclick="selectPaymentStatus('refunded', this)">Refunded</button>
                        </div>
                        <input type="hidden" id="paymentStatus" value="">
                    </div>
                    <div class="col-lg-2 text-lg-end">
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-3 w-100 w-lg-auto" onclick="resetPaymentFilters()">
                            <i class="bi bi-arrow-counterclockwise me-1"></i> Reset
                        </button>
                    </div>
                </div>
            </div>

            <div class="panel-card">
                <div class="table-responsive">
                    <table class="table table-hover table-modern mb-0 small">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Payer</th>
                                <th>Target</th>
                                <th>Method</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th class="text-end">Paid At</th>
                            </tr>
                        </thead>
                        <tbody id="paymentsBody">
                            <tr>
                                <td colspan="7" class="text-center text-muted py-5">
                                    <div class="spinner-border spinner-border-sm text-secondary me-2"></div>
                                    Loading payments...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div id="paymentsPagination" class="d-flex flex-wrap justify-content-between align-items-center gap-2 px-4 py-3 border-top bg-light bg-opacity-50 small"></div>
            </div>
        </div>

        <div class="tab-pane fade" id="subscriptionsPane" role="tabpanel">
            <div class="filter-bar mb-4">
                <div class="row g-3 align-items-center">
                    <div class="col-lg-10">
                        <div class="status-pills d-flex flex-wrap gap-2" id="subStatusPills">
                            <button type="button" class="btn active" data-status="" onclick="selectSubStatus('', this)">All Statuses</button>
                            <button type="button" class="btn" data-status="active" onclick="selectSubStatus('active', this)">Active</button>
                            <button type="button" class="btn" data-status="pending" onclick="selectSubStatus('pending', this)">Pending</button>
                            <button type="button" class="btn" data-status="expired" onclick="selectSubStatus('expired', this)">Expired</button>
                        </div>
                        <input type="hidden" id="subStatus" value="">
                    </div>
                    <div class="col-lg-2 text-lg-end">
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-3 w-100 w-lg-auto" onclick="resetSubFilters()">
                            <i class="bi bi-arrow-counterclockwise me-1"></i> Reset
                        </button>
                    </div>
                </div>
            </div>

            <div class="panel-card">
                <div class="table-responsive">
                    <table class="table table-hover table-modern mb-0 small">
                        <thead>
                            <tr>
                                <th>Subscriber</th>
                                <th>Role</th>
                                <th>Plan</th>
                                <th>Type</th>
                                <th>Period</th>
                                <th class="text-end">Status</th>
                            </tr>
                        </thead>
                        <tbody id="subsBody">
                            <tr>
                                <td colspan="6" class="text-center text-muted py-5">
                                    <div class="spinner-border spinner-border-sm text-secondary me-2"></div>
                                    Loading subscriptions...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div id="subsPagination" class="d-flex flex-wrap justify-content-between align-items-center gap-2 px-4 py-3 border-top bg-light bg-opacity-50 small"></div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    let activeTab = 'payments';
    let currentPaymentsPage = 1;
    let currentSubsPage = 1;
    let paymentsTotal = 0;
    let subsTotal = 0;
    let subsLoadedOnce = false;

    function getInitials(name) {
        if (!name) return 'NA';
        const parts = name.replace(/^Dr\.\s*/i, '').trim().split(/\s+/);
        return parts.slice(0, 2).map(p => p[0].toUpperCase()).join('');
    }

    function statusBadge(status) {
        if (status === 'paid' || status === 'active') {
            const label = status === 'paid' ? 'Paid' : 'Active';
            return `<span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle px-2 py-1"><span class="status-dot bg-success"></span>${label}</span>`;
        }
        if (status === 'pending') {
            return '<span class="badge rounded-pill bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1"><span class="status-dot bg-warning"></span>Pending</span>';
        }
        if (status === 'expired' || status === 'refunded') {
            const label = status === 'expired' ? 'Expired' : 'Refunded';
            return `<span class="badge rounded-pill bg-secondary-subtle text-secondary border border-secondary-subtle px-2 py-1"><span class="status-dot bg-secondary"></span>${label}</span>`;
        }
        return `<span class="badge rounded-pill bg-danger-subtle text-danger border border-danger-subtle px-2 py-1"><span class="status-dot bg-danger"></span>${status || 'Failed'}</span>`;
    }

    function methodBadge(method) {
        if (method === 'stripe') {
            return '<span class="badge bg-primary-subtle text-primary border border-primary-subtle fw-medium px-2 py-1"><i class="bi bi-credit-card-2-front me-1"></i>Stripe</span>';
        }
        if (method === 'cliq') {
            return '<span class="badge bg-info-subtle text-info-emphasis border border-info-subtle fw-medium px-2 py-1"><i class="bi bi-bank me-1"></i>CliQ</span>';
        }
        return `<span class="badge bg-light text-dark border fw-medium px-2 py-1"><i class="bi bi-cash-stack me-1"></i>${method ? method.toUpperCase() : '-'}</span>`;
    }

    function roleBadge(role) {
        if (role === 'doctor') {
            return '<span class="badge bg-success-subtle text-success border border-success-subtle fw-medium px-2 py-1">Doctor</span>';
        }
        if (role === 'guardian') {
            return '<span class="badge bg-info-subtle text-info-emphasis border border-info-subtle fw-medium px-2 py-1">Guardian</span>';
        }
        if (role === 'patient') {
            return '<span class="badge bg-primary-subtle text-primary border border-primary-subtle fw-medium px-2 py-1">Patient</span>';
        }
        return `<span class="badge bg-light text-dark border fw-medium px-2 py-1">${role || '-'}</span>`;
    }

    function setLoadingState(isLoading) {
        const refreshIcon = document.getElementById('refreshIcon');
        const refreshBtn = document.getElementById('refreshBtn');
        refreshIcon.classList.toggle('spin-icon', isLoading);
        refreshBtn.disabled = isLoading;
    }

    function updateSummaryBadge() {
        const summaryEl = document.getElementById('activeSummaryBadge');
        if (activeTab === 'payments') {
            summaryEl.textContent = `${paymentsTotal} ${paymentsTotal === 1 ? 'payment' : 'payments'}`;
        } else {
            summaryEl.textContent = `${subsTotal} ${subsTotal === 1 ? 'subscription' : 'subscriptions'}`;
        }
    }

    function switchTab(tab) {
        activeTab = tab;
        if (tab === 'subscriptions' && !subsLoadedOnce) {
            loadSubscriptions(1);
        } else {
            updateSummaryBadge();
        }
    }

    function refreshActiveTab() {
        if (activeTab === 'payments') {
            loadPayments(currentPaymentsPage);
        } else {
            loadSubscriptions(currentSubsPage);
        }
    }

    function selectPaymentStatus(status, btn) {
        document.getElementById('paymentStatus').value = status;
        document.querySelectorAll('#paymentStatusPills .btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        loadPayments(1);
    }

    function resetPaymentFilters() {
        document.getElementById('paymentType').value = 'subscriptions';
        document.getElementById('paymentStatus').value = '';
        document.querySelectorAll('#paymentStatusPills .btn').forEach(b => {
            b.classList.toggle('active', b.dataset.status === '');
        });
        loadPayments(1);
    }

    function selectSubStatus(status, btn) {
        document.getElementById('subStatus').value = status;
        document.querySelectorAll('#subStatusPills .btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        loadSubscriptions(1);
    }

    function resetSubFilters() {
        document.getElementById('subStatus').value = '';
        document.querySelectorAll('#subStatusPills .btn').forEach(b => {
            b.classList.toggle('active', b.dataset.status === '');
        });
        loadSubscriptions(1);
    }

    async function loadPayments(page = 1) {
        currentPaymentsPage = page;
        const type = document.getElementById('paymentType').value;
        const status = document.getElementById('paymentStatus').value;

        const params = new URLSearchParams({ page, type });
        if (status) params.append('status', status);

        setLoadingState(true);

        try {
            const res = await apiRequest(`/payments?${params.toString()}`);
            if (!res) return;

            paymentsTotal = res.total ?? 0;
            document.getElementById('paymentsCountBadge').textContent = paymentsTotal;
            updateSummaryBadge();

            const body = document.getElementById('paymentsBody');
            if (!res.data || res.data.length === 0) {
                body.innerHTML = `
                    <tr>
                        <td colspan="7" class="text-center text-muted py-5">
                            <i class="bi bi-receipt-cutoff fs-2 text-secondary d-block mb-2"></i>
                            <div class="fw-semibold text-dark">No payment records found</div>
                            <div class="small">Try switching payment type or clearing the status filter.</div>
                        </td>
                    </tr>
                `;
            } else {
                body.innerHTML = res.data.map(p => {
                    const targetHtml = p.subscription_id
                        ? `
                            <div class="fw-semibold text-dark">${p.subscription?.plan?.name || '-'}</div>
                            <div class="text-muted" style="font-size: 0.76rem;"><i class="bi bi-box-seam me-1"></i>Subscription Plan</div>
                        `
                        : `
                            <div class="fw-semibold text-dark">Appointment #${p.appointment_id || '-'}</div>
                            <div class="text-muted" style="font-size: 0.76rem;"><i class="bi bi-person-badge me-1"></i>${p.doctor?.user?.name || '-'}</div>
                        `;

                    const refHtml = p.transaction_ref
                        ? `<div class="text-muted font-monospace" style="font-size: 0.72rem;" title="${p.transaction_ref}">${p.transaction_ref.length > 18 ? p.transaction_ref.substring(0, 18) + '...' : p.transaction_ref}</div>`
                        : '';

                    const receiptHtml = p.receipt_image
                        ? `<div class="mt-1"><a href="/storage/${p.receipt_image}" target="_blank" class="link-primary text-decoration-none" style="font-size: 0.75rem;"><i class="bi bi-image me-1"></i>Receipt</a></div>`
                        : '';

                    return `
                        <tr>
                            <td class="text-nowrap">
                                <span class="fw-semibold font-monospace text-dark">#${p.id}</span>
                                ${refHtml}
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="avatar-circle bg-primary-subtle text-primary">
                                        ${getInitials(p.user?.name)}
                                    </div>
                                    <div>
                                        <div class="fw-semibold text-dark">${p.user?.name || '-'}</div>
                                        <div class="text-muted" style="font-size: 0.78rem;">${p.user?.email || ''}</div>
                                    </div>
                                </div>
                            </td>
                            <td>${targetHtml}</td>
                            <td class="text-nowrap">
                                ${methodBadge(p.method)}
                                ${receiptHtml}
                            </td>
                            <td class="fw-bold text-dark text-nowrap amount-cell">${Number(p.amount).toFixed(2)} <span class="text-muted fw-normal">JOD</span></td>
                            <td class="text-nowrap">${statusBadge(p.status)}</td>
                            <td class="text-end text-nowrap text-muted">
                                ${p.paid_at ? p.paid_at.substring(0, 16).replace('T', ' ') : '<span class="text-muted">-</span>'}
                            </td>
                        </tr>
                    `;
                }).join('');
            }

            document.getElementById('paymentsPagination').innerHTML = `
                <span class="text-muted">Showing page <strong class="text-dark">${res.current_page}</strong> of <strong class="text-dark">${res.last_page}</strong> (${res.total} total)</span>
                <div class="btn-group btn-group-sm">
                    <button class="btn btn-outline-secondary rounded-start-3 px-3" ${res.current_page <= 1 ? 'disabled' : ''} onclick="loadPayments(${res.current_page - 1})">
                        <i class="bi bi-chevron-left me-1"></i>Previous
                    </button>
                    <button class="btn btn-outline-secondary rounded-end-3 px-3" ${res.current_page >= res.last_page ? 'disabled' : ''} onclick="loadPayments(${res.current_page + 1})">
                        Next<i class="bi bi-chevron-right ms-1"></i>
                    </button>
                </div>
            `;
        } catch (err) {
            showAlert(err.message, 'danger');
        } finally {
            setLoadingState(false);
        }
    }

    async function loadSubscriptions(page = 1) {
        currentSubsPage = page;
        subsLoadedOnce = true;
        const status = document.getElementById('subStatus').value;
        const params = new URLSearchParams({ page });
        if (status) params.append('status', status);

        setLoadingState(true);

        try {
            const res = await apiRequest(`/subscriptions?${params.toString()}`);
            if (!res) return;

            subsTotal = res.total ?? 0;
            document.getElementById('subsCountBadge').textContent = subsTotal;
            updateSummaryBadge();

            const body = document.getElementById('subsBody');
            if (!res.data || res.data.length === 0) {
                body.innerHTML = `
                    <tr>
                        <td colspan="6" class="text-center text-muted py-5">
                            <i class="bi bi-calendar-x fs-2 text-secondary d-block mb-2"></i>
                            <div class="fw-semibold text-dark">No subscriptions found</div>
                            <div class="small">Try clearing the status filter to view all records.</div>
                        </td>
                    </tr>
                `;
            } else {
                body.innerHTML = res.data.map(sub => {
                    const fromDate = sub.from_date ? sub.from_date.substring(0, 10) : '-';
                    const toDate = sub.to_date ? sub.to_date.substring(0, 10) : '-';
                    const typeBadge = sub.is_trial
                        ? '<span class="badge bg-info-subtle text-info-emphasis border border-info-subtle fw-medium px-2 py-1"><i class="bi bi-stars me-1"></i>Trial</span>'
                        : '<span class="badge bg-dark-subtle text-dark border fw-medium px-2 py-1"><i class="bi bi-patch-check me-1"></i>Paid</span>';

                    return `
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="avatar-circle bg-success-subtle text-success">
                                        ${getInitials(sub.user?.name)}
                                    </div>
                                    <div>
                                        <div class="fw-semibold text-dark">${sub.user?.name || '-'}</div>
                                        <div class="text-muted" style="font-size: 0.78rem;">${sub.user?.email || ''}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="text-nowrap">${roleBadge(sub.user?.primary_role)}</td>
                            <td class="fw-semibold text-dark">${sub.plan?.name || '-'}</td>
                            <td class="text-nowrap">${typeBadge}</td>
                            <td class="text-nowrap">
                                <span class="text-dark fw-medium">${fromDate}</span>
                                <i class="bi bi-arrow-right text-muted mx-1"></i>
                                <span class="text-muted">${toDate}</span>
                            </td>
                            <td class="text-end text-nowrap">${statusBadge(sub.status)}</td>
                        </tr>
                    `;
                }).join('');
            }

            document.getElementById('subsPagination').innerHTML = `
                <span class="text-muted">Showing page <strong class="text-dark">${res.current_page}</strong> of <strong class="text-dark">${res.last_page}</strong> (${res.total} total)</span>
                <div class="btn-group btn-group-sm">
                    <button class="btn btn-outline-secondary rounded-start-3 px-3" ${res.current_page <= 1 ? 'disabled' : ''} onclick="loadSubscriptions(${res.current_page - 1})">
                        <i class="bi bi-chevron-left me-1"></i>Previous
                    </button>
                    <button class="btn btn-outline-secondary rounded-end-3 px-3" ${res.current_page >= res.last_page ? 'disabled' : ''} onclick="loadSubscriptions(${res.current_page + 1})">
                        Next<i class="bi bi-chevron-right ms-1"></i>
                    </button>
                </div>
            `;
        } catch (err) {
            showAlert(err.message, 'danger');
        } finally {
            setLoadingState(false);
        }
    }

    loadPayments();
</script>
@endpush