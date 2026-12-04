@extends('admin.layouts.app')

@section('title', 'Dashboard')
@section('page_title', 'Platform Overview')

@section('content')
    <style>
        .hero-banner {
            background: linear-gradient(135deg, #0f172a 0%, #134e4a 100%);
            border-radius: 1rem;
            color: #ffffff;
            position: relative;
            overflow: hidden;
        }
        .hero-banner::after {
            content: '';
            position: absolute;
            width: 240px;
            height: 240px;
            background: radial-gradient(circle, rgba(20, 184, 166, 0.25) 0%, rgba(20, 184, 166, 0) 70%);
            top: -80px;
            right: -40px;
            pointer-events: none;
        }
        .kpi-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 1rem;
            transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
            height: 100%;
        }
        .kpi-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 24px -8px rgba(15, 23, 42, 0.08);
            border-color: #cbd5e1;
        }
        .kpi-icon {
            width: 44px;
            height: 44px;
            border-radius: 0.75rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            flex-shrink: 0;
        }
        .kpi-value {
            font-size: 1.85rem;
            font-weight: 700;
            letter-spacing: -0.02em;
            font-variant-numeric: tabular-nums;
            line-height: 1.2;
        }
        .panel-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 1rem;
            overflow: hidden;
        }
        .panel-header {
            padding: 1.1rem 1.35rem;
            border-bottom: 1px solid #f1f5f9;
            background: #ffffff;
        }
        .table-modern thead th {
            background-color: #f8fafc;
            color: #64748b;
            font-size: 0.72rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            border-bottom: 1px solid #e2e8f0;
            padding: 0.75rem 1.25rem;
        }
        .table-modern tbody td {
            padding: 0.9rem 1.25rem;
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
        .ratio-bar {
            height: 6px;
            border-radius: 999px;
            background-color: #e2e8f0;
            overflow: hidden;
            display: flex;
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

    <div class="hero-banner p-4 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge bg-info bg-opacity-25 text-info border border-info border-opacity-25 rounded-pill px-3 py-1">
                    <i class="bi bi-activity me-1"></i> Live System Metrics
                </span>
                <span class="small text-white-50" id="lastUpdatedText">Syncing...</span>
            </div>
            <h4 class="fw-bold mb-1">Welcome back to Tawazun Control</h4>
            <p class="mb-0 text-white-50 small">Monitor patient growth, review doctor licenses, and track Stripe subscription revenue in real time.</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('admin.ui.plans') }}" class="btn btn-sm btn-outline-light px-3 py-2 rounded-3">
                <i class="bi bi-box-seam me-1"></i> Manage Plans
            </a>
            <button id="refreshBtn" class="btn btn-sm btn-light text-dark fw-semibold px-3 py-2 rounded-3" onclick="loadDashboard()">
                <i class="bi bi-arrow-clockwise me-1" id="refreshIcon"></i> Refresh
            </button>
        </div>
    </div>

    <div class="row g-3 mb-4" id="statsGrid">
        <div class="col-sm-6 col-xl-3">
            <div class="kpi-card p-3 p-lg-4 d-flex flex-column justify-content-between">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <div class="text-muted small fw-medium">Total Users</div>
                        <div class="kpi-value text-dark mt-1" id="statTotalUsers">0</div>
                    </div>
                    <div class="kpi-icon bg-primary-subtle text-primary">
                        <i class="bi bi-people-fill"></i>
                    </div>
                </div>
                <div class="d-flex align-items-center justify-content-between pt-2 border-top border-light-subtle small">
                    <span class="text-muted">Registered Guardians</span>
                    <span class="badge bg-primary-subtle text-primary rounded-pill px-2" id="statGuardians">0</span>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="kpi-card p-3 p-lg-4 d-flex flex-column justify-content-between">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div>
                        <div class="text-muted small fw-medium">Active Patients</div>
                        <div class="kpi-value text-dark mt-1" id="statTotalPatients">0</div>
                    </div>
                    <div class="kpi-icon bg-info-subtle text-info">
                        <i class="bi bi-heart-pulse-fill"></i>
                    </div>
                </div>
                <div>
                    <div class="ratio-bar mb-2">
                        <div id="kidsRatioBar" class="bg-info" style="width: 50%"></div>
                        <div id="adultsRatioBar" class="bg-primary" style="width: 50%"></div>
                    </div>
                    <div class="d-flex justify-content-between small text-muted">
                        <span><i class="bi bi-circle-fill text-info me-1" style="font-size: 0.5rem;"></i>Kids: <strong class="text-dark" id="statKids">0</strong></span>
                        <span><i class="bi bi-circle-fill text-primary me-1" style="font-size: 0.5rem;"></i>Adults: <strong class="text-dark" id="statAdults">0</strong></span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="kpi-card p-3 p-lg-4 d-flex flex-column justify-content-between">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <div class="text-muted small fw-medium">Approved Doctors</div>
                        <div class="kpi-value text-dark mt-1" id="statApprovedDoctors">0</div>
                    </div>
                    <div class="kpi-icon bg-success-subtle text-success">
                        <i class="bi bi-patch-check-fill"></i>
                    </div>
                </div>
                <div class="d-flex align-items-center justify-content-between pt-2 border-top border-light-subtle small">
                    <span class="text-muted">Awaiting Verification</span>
                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill px-2" id="statPendingDoctors">0</span>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="kpi-card p-3 p-lg-4 d-flex flex-column justify-content-between">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <div class="text-muted small fw-medium">Platform Revenue</div>
                        <div class="kpi-value text-dark mt-1">
                            <span id="statRevenue">0.00</span>
                            <span class="fs-6 fw-semibold text-muted">JOD</span>
                        </div>
                    </div>
                    <div class="kpi-icon bg-warning-subtle text-warning-emphasis">
                        <i class="bi bi-wallet2"></i>
                    </div>
                </div>
                <div class="d-flex align-items-center justify-content-between pt-2 border-top border-light-subtle small text-muted">
                    <span>Subs: <strong class="text-dark" id="statActiveSubs">0</strong></span>
                    <span>Appointments: <strong class="text-dark" id="statAppointments">0</strong></span>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="panel-card h-100 d-flex flex-column">
                <div class="panel-header d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center gap-2">
                        <h6 class="fw-bold mb-0 text-dark">Pending Doctor Applications</h6>
                        <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill" id="pendingBadgeCount">0</span>
                    </div>
                    <a href="{{ route('admin.ui.doctors') }}" class="btn btn-sm btn-light border rounded-3 fw-medium">
                        View All <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
                <div class="table-responsive flex-grow-1">
                    <table class="table table-hover table-modern mb-0 small">
                        <thead>
                            <tr>
                                <th>Doctor</th>
                                <th>Specialization</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody id="pendingDoctorsBody">
                            <tr>
                                <td colspan="3" class="text-center text-muted py-5">
                                    <div class="spinner-border spinner-border-sm text-secondary me-2"></div>
                                    Loading applications...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="panel-card h-100 d-flex flex-column">
                <div class="panel-header d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="fw-bold mb-0 text-dark">Recent Subscription Payments</h6>
                    </div>
                    <a href="{{ route('admin.ui.payments') }}" class="btn btn-sm btn-light border rounded-3 fw-medium">
                        View All <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
                <div class="table-responsive flex-grow-1">
                    <table class="table table-hover table-modern mb-0 small">
                        <thead>
                            <tr>
                                <th>Subscriber</th>
                                <th>Plan</th>
                                <th>Amount</th>
                                <th class="text-end">Status</th>
                            </tr>
                        </thead>
                        <tbody id="recentPaymentsBody">
                            <tr>
                                <td colspan="4" class="text-center text-muted py-5">
                                    <div class="spinner-border spinner-border-sm text-secondary me-2"></div>
                                    Loading payments...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function getInitials(name) {
        if (!name) return 'NA';
        const parts = name.replace(/^Dr\.\s*/i, '').trim().split(/\s+/);
        return parts.slice(0, 2).map(p => p[0].toUpperCase()).join('');
    }

    function renderPaymentStatus(status) {
        if (status === 'paid') {
            return '<span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle px-2 py-1"><span class="status-dot bg-success"></span>Paid</span>';
        }
        if (status === 'pending') {
            return '<span class="badge rounded-pill bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1"><span class="status-dot bg-warning"></span>Pending</span>';
        }
        if (status === 'refunded') {
            return '<span class="badge rounded-pill bg-secondary-subtle text-secondary border border-secondary-subtle px-2 py-1"><span class="status-dot bg-secondary"></span>Refunded</span>';
        }
        return '<span class="badge rounded-pill bg-danger-subtle text-danger border border-danger-subtle px-2 py-1"><span class="status-dot bg-danger"></span>Failed</span>';
    }

    async function loadDashboard() {
        const refreshIcon = document.getElementById('refreshIcon');
        const refreshBtn = document.getElementById('refreshBtn');
        refreshIcon.classList.add('spin-icon');
        refreshBtn.disabled = true;

        try {
            const data = await apiRequest('/dashboard');
            if (!data) return;

            const s = data.stats;
            document.getElementById('statTotalUsers').textContent = s.total_users;
            document.getElementById('statGuardians').textContent = s.guardians_count;
            document.getElementById('statTotalPatients').textContent = s.total_patients;
            document.getElementById('statKids').textContent = s.kids_count;
            document.getElementById('statAdults').textContent = s.adults_count;
            document.getElementById('statApprovedDoctors').textContent = s.approved_doctors;
            document.getElementById('statPendingDoctors').textContent = s.pending_doctors;
            document.getElementById('pendingBadgeCount').textContent = s.pending_doctors;
            document.getElementById('statRevenue').textContent = Number(s.platform_revenue).toFixed(2);
            document.getElementById('statActiveSubs').textContent = s.active_subscriptions;
            document.getElementById('statAppointments').textContent = s.total_appointments;

            const totalP = Number(s.total_patients) || 0;
            const kidsPct = totalP > 0 ? Math.round((Number(s.kids_count) / totalP) * 100) : 50;
            document.getElementById('kidsRatioBar').style.width = `${kidsPct}%`;
            document.getElementById('adultsRatioBar').style.width = `${100 - kidsPct}%`;

            const doctorsBody = document.getElementById('pendingDoctorsBody');
            if (!data.pending_doctors || data.pending_doctors.length === 0) {
                doctorsBody.innerHTML = `
                    <tr>
                        <td colspan="3" class="text-center text-muted py-5">
                            <i class="bi bi-check-circle fs-3 text-success d-block mb-2"></i>
                            All caught up! No pending applications.
                        </td>
                    </tr>
                `;
            } else {
                doctorsBody.innerHTML = data.pending_doctors.map(doc => `
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="avatar-circle bg-success-subtle text-success">
                                    ${getInitials(doc.user?.name)}
                                </div>
                                <div>
                                    <div class="fw-semibold text-dark">${doc.user?.name || '-'}</div>
                                    <div class="text-muted" style="font-size: 0.78rem;">${doc.user?.email || ''}</div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border fw-normal">${doc.specialization}</span>
                        </td>
                        <td class="text-end text-nowrap">
                            <button class="btn btn-sm btn-success rounded-3 px-2 me-1" onclick="handleDoctorAction(${doc.id}, 'approve', this)">
                                <i class="bi bi-check-lg"></i> Approve
                            </button>
                            <button class="btn btn-sm btn-outline-danger rounded-3 px-2" onclick="handleDoctorAction(${doc.id}, 'reject', this)">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </td>
                    </tr>
                `).join('');
            }

            const paymentsBody = document.getElementById('recentPaymentsBody');
            if (!data.recent_payments || data.recent_payments.length === 0) {
                paymentsBody.innerHTML = `
                    <tr>
                        <td colspan="4" class="text-center text-muted py-5">
                            <i class="bi bi-receipt fs-3 text-secondary d-block mb-2"></i>
                            No subscription payments recorded yet.
                        </td>
                    </tr>
                `;
            } else {
                paymentsBody.innerHTML = data.recent_payments.map(pay => `
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="avatar-circle bg-primary-subtle text-primary">
                                    ${getInitials(pay.user?.name)}
                                </div>
                                <div>
                                    <div class="fw-semibold text-dark">${pay.user?.name || '-'}</div>
                                    <div class="text-muted" style="font-size: 0.78rem;">${pay.method ? pay.method.toUpperCase() : 'STRIPE'}</div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="fw-medium text-dark">${pay.subscription?.plan?.name || '-'}</span>
                        </td>
                        <td class="fw-bold text-dark text-nowrap">${Number(pay.amount).toFixed(2)} JOD</td>
                        <td class="text-end">${renderPaymentStatus(pay.status)}</td>
                    </tr>
                `).join('');
            }

            document.getElementById('lastUpdatedText').textContent = `Updated ${new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}`;
        } catch (err) {
            showAlert(err.message, 'danger');
        } finally {
            refreshIcon.classList.remove('spin-icon');
            refreshBtn.disabled = false;
        }
    }

    async function handleDoctorAction(doctorId, action, btn) {
        if (btn) btn.disabled = true;
        try {
            const res = await apiRequest(`/doctors/${doctorId}/${action}`, { method: 'PATCH' });
            showAlert(res.message, 'success');
            loadDashboard();
        } catch (err) {
            showAlert(err.message, 'danger');
            if (btn) btn.disabled = false;
        }
    }

    loadDashboard();
</script>
@endpush