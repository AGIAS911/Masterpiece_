@extends('admin.layouts.app')

@section('title', 'Doctors')
@section('page_title', 'Doctors Management')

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
        .panel-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 1rem;
            overflow: hidden;
        }
        .filter-bar {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 1rem;
            padding: 1.15rem 1.35rem;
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
            width: 38px;
            height: 38px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.82rem;
            font-weight: 700;
            flex-shrink: 0;
        }
        .avatar-lg {
            width: 54px;
            height: 54px;
            font-size: 1.15rem;
        }
        .status-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 6px;
        }
        .modal-clean .modal-content {
            border: none;
            border-radius: 1rem;
            overflow: hidden;
            box-shadow: 0 20px 45px rgba(15, 23, 42, 0.18);
        }
        .info-tile {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 0.75rem;
            padding: 0.85rem 1rem;
            height: 100%;
        }
        .info-label {
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #64748b;
            font-weight: 600;
            margin-bottom: 0.25rem;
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
                    <i class="bi bi-person-badge me-1"></i> Medical Directory
                </span>
                <span class="small text-white-50" id="totalDoctorsBadge">0 doctors</span>
            </div>
            <h4 class="fw-bold mb-1">Doctors Verification & Directory</h4>
            <p class="mb-0 text-white-50 small">Review submitted medical licenses, approve new specialists, and monitor active practice profiles.</p>
        </div>
        <button id="refreshBtn" class="btn btn-sm btn-light text-dark fw-semibold px-3 py-2 rounded-3" onclick="loadDoctors(currentPage)">
            <i class="bi bi-arrow-clockwise me-1" id="refreshIcon"></i> Refresh
        </button>
    </div>

    <div class="filter-bar mb-4">
        <div class="row g-3 align-items-center">
            <div class="col-lg-5">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light border-end-0 text-muted">
                        <i class="bi bi-search"></i>
                    </span>
                    <input type="text" id="searchInput" class="form-control border-start-0 ps-0" placeholder="Search by name, email, or specialization...">
                    <button class="btn btn-dark px-3" type="button" onclick="loadDoctors(1)">Search</button>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="status-pills d-flex flex-wrap gap-2" id="statusPills">
                    <button type="button" class="btn active" data-status="" onclick="selectStatus('', this)">All</button>
                    <button type="button" class="btn" data-status="pending" onclick="selectStatus('pending', this)">Pending</button>
                    <button type="button" class="btn" data-status="approved" onclick="selectStatus('approved', this)">Approved</button>
                    <button type="button" class="btn" data-status="rejected" onclick="selectStatus('rejected', this)">Rejected</button>
                </div>
                <input type="hidden" id="statusFilter" value="">
            </div>
            <div class="col-lg-2 text-lg-end">
                <button type="button" class="btn btn-sm btn-outline-secondary rounded-3 w-100 w-lg-auto" onclick="resetFilters()">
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
                        <th>Doctor</th>
                        <th>Specialization</th>
                        <th>Experience</th>
                        <th>Consultation Mode</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody id="doctorsBody">
                    <tr>
                        <td colspan="6" class="text-center text-muted py-5">
                            <div class="spinner-border spinner-border-sm text-secondary me-2"></div>
                            Loading doctors...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div id="doctorsPagination" class="d-flex flex-wrap justify-content-between align-items-center gap-2 px-4 py-3 border-top bg-light bg-opacity-50 small"></div>
    </div>

    <div class="modal fade modal-clean" id="doctorModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header border-bottom px-4 py-3">
                    <h6 class="modal-title fw-bold text-dark mb-0">
                        <i class="bi bi-file-earmark-medical text-success me-2"></i>Doctor Profile Details
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4 small" id="doctorModalBody"></div>
                <div class="modal-footer bg-light px-4 py-3 border-top d-flex justify-content-between" id="doctorModalFooter"></div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    let currentPage = 1;
    const doctorModal = new bootstrap.Modal(document.getElementById('doctorModal'));

    function getInitials(name) {
        if (!name) return 'DR';
        const parts = name.replace(/^Dr\.\s*/i, '').trim().split(/\s+/);
        return parts.slice(0, 2).map(p => p[0].toUpperCase()).join('');
    }

    function statusBadge(status) {
        if (status === 'approved') {
            return '<span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle px-2 py-1"><span class="status-dot bg-success"></span>Approved</span>';
        }
        if (status === 'pending') {
            return '<span class="badge rounded-pill bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1"><span class="status-dot bg-warning"></span>Pending</span>';
        }
        return '<span class="badge rounded-pill bg-danger-subtle text-danger border border-danger-subtle px-2 py-1"><span class="status-dot bg-danger"></span>Rejected</span>';
    }

    function modeBadge(mode) {
        if (mode === 'online_only') {
            return '<span class="badge bg-info-subtle text-info-emphasis border border-info-subtle fw-medium px-2 py-1"><i class="bi bi-camera-video me-1"></i>Online Only</span>';
        }
        if (mode === 'clinic_only') {
            return '<span class="badge bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle fw-medium px-2 py-1"><i class="bi bi-hospital me-1"></i>Clinic Only</span>';
        }
        return '<span class="badge bg-primary-subtle text-primary border border-primary-subtle fw-medium px-2 py-1"><i class="bi bi-grid me-1"></i>Online & Clinic</span>';
    }

    function selectStatus(status, btn) {
        document.getElementById('statusFilter').value = status;
        document.querySelectorAll('#statusPills .btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        loadDoctors(1);
    }

    function resetFilters() {
        document.getElementById('searchInput').value = '';
        document.getElementById('statusFilter').value = '';
        document.querySelectorAll('#statusPills .btn').forEach(b => {
            b.classList.toggle('active', b.dataset.status === '');
        });
        loadDoctors(1);
    }

    document.getElementById('searchInput').addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            loadDoctors(1);
        }
    });

    async function loadDoctors(page = 1) {
        currentPage = page;
        const search = document.getElementById('searchInput').value.trim();
        const status = document.getElementById('statusFilter').value;

        const params = new URLSearchParams({ page });
        if (search) params.append('search', search);
        if (status) params.append('status', status);

        const refreshIcon = document.getElementById('refreshIcon');
        const refreshBtn = document.getElementById('refreshBtn');
        refreshIcon.classList.add('spin-icon');
        refreshBtn.disabled = true;

        try {
            const res = await apiRequest(`/doctors?${params.toString()}`);
            if (!res) return;

            document.getElementById('totalDoctorsBadge').textContent = `${res.total} ${res.total === 1 ? 'doctor' : 'doctors'}`;

            const body = document.getElementById('doctorsBody');
            if (!res.data || res.data.length === 0) {
                body.innerHTML = `
                    <tr>
                        <td colspan="6" class="text-center text-muted py-5">
                            <i class="bi bi-person-x fs-2 text-secondary d-block mb-2"></i>
                            <div class="fw-semibold text-dark">No doctors matched your filter</div>
                            <div class="small">Try adjusting your search keywords or status filter.</div>
                        </td>
                    </tr>
                `;
            } else {
                body.innerHTML = res.data.map(doc => `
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
                            <span class="badge bg-light text-dark border fw-normal px-2 py-1">${doc.specialization}</span>
                        </td>
                        <td class="fw-medium text-dark text-nowrap">${doc.experience_years} yrs</td>
                        <td class="text-nowrap">${modeBadge(doc.consultation_mode)}</td>
                        <td class="text-nowrap">${statusBadge(doc.status)}</td>
                        <td class="text-end text-nowrap">
                            <button class="btn btn-sm btn-light border rounded-3 px-2 me-1" onclick="viewDoctor(${doc.id})" title="View Profile">
                                <i class="bi bi-eye me-1"></i>View
                            </button>
                            ${doc.status !== 'approved' ? `
                                <button class="btn btn-sm btn-success rounded-3 px-2 me-1" onclick="updateDoctorStatus(${doc.id}, 'approve', this)">
                                    <i class="bi bi-check-lg me-1"></i>Approve
                                </button>
                            ` : ''}
                            ${doc.status !== 'rejected' ? `
                                <button class="btn btn-sm btn-outline-danger rounded-3 px-2" onclick="updateDoctorStatus(${doc.id}, 'reject', this)" title="Reject">
                                    <i class="bi bi-x-lg"></i>
                                </button>
                            ` : ''}
                        </td>
                    </tr>
                `).join('');
            }

            renderPagination(res);
        } catch (err) {
            showAlert(err.message, 'danger');
        } finally {
            refreshIcon.classList.remove('spin-icon');
            refreshBtn.disabled = false;
        }
    }

    function renderPagination(res) {
        const container = document.getElementById('doctorsPagination');
        container.innerHTML = `
            <span class="text-muted">Showing page <strong class="text-dark">${res.current_page}</strong> of <strong class="text-dark">${res.last_page}</strong> (${res.total} total)</span>
            <div class="btn-group btn-group-sm">
                <button class="btn btn-outline-secondary rounded-start-3 px-3" ${res.current_page <= 1 ? 'disabled' : ''} onclick="loadDoctors(${res.current_page - 1})">
                    <i class="bi bi-chevron-left me-1"></i>Previous
                </button>
                <button class="btn btn-outline-secondary rounded-end-3 px-3" ${res.current_page >= res.last_page ? 'disabled' : ''} onclick="loadDoctors(${res.current_page + 1})">
                    Next<i class="bi bi-chevron-right ms-1"></i>
                </button>
            </div>
        `;
    }

    async function viewDoctor(id) {
        try {
            const res = await apiRequest(`/doctors/${id}`);
            if (!res) return;

            const d = res.doctor;
            const licenseHtml = d.license_image
                ? `<a href="/storage/${d.license_image}" target="_blank" class="btn btn-sm btn-dark rounded-3"><i class="bi bi-box-arrow-up-right me-1"></i>Open License File</a>`
                : '<span class="badge bg-light text-muted border">Not uploaded</span>';

            document.getElementById('doctorModalBody').innerHTML = `
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 p-3 rounded-4 bg-light border mb-4">
                    <div class="d-flex align-items-center gap-3">
                        <div class="avatar-circle avatar-lg bg-success-subtle text-success">
                            ${getInitials(d.user?.name)}
                        </div>
                        <div>
                            <div class="fs-6 fw-bold text-dark">${d.user?.name || '-'}</div>
                            <div class="text-muted">${d.user?.email || '-'} &bull; ${d.user?.phone_number || 'No phone'}</div>
                        </div>
                    </div>
                    <div>${statusBadge(d.status)}</div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <div class="info-tile">
                            <div class="info-label">Active Patients</div>
                            <div class="fs-5 fw-bold text-dark">${d.active_patients_count ?? 0}</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="info-tile">
                            <div class="info-label">Total Appointments</div>
                            <div class="fs-5 fw-bold text-dark">${d.appointments_count ?? 0}</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="info-tile">
                            <div class="info-label">Subscription Plan</div>
                            <div class="fs-6 fw-bold text-primary mt-1">${d.user?.active_subscription?.plan?.name || 'Free Tier'}</div>
                        </div>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <div class="info-tile">
                            <div class="info-label">Practice Details</div>
                            <div class="mb-1"><strong>Specialization:</strong> ${d.specialization}</div>
                            <div class="mb-1"><strong>Experience:</strong> ${d.experience_years} years</div>
                            <div class="mb-1"><strong>Mode:</strong> ${modeBadge(d.consultation_mode)}</div>
                            <div><strong>Clinic Address:</strong> ${d.clinic_address || 'Online only'}</div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="info-tile">
                            <div class="info-label">Fees & Verification</div>
                            <div class="mb-1"><strong>Online Fee:</strong> ${Number(d.online_fee).toFixed(2)} JOD</div>
                            <div class="mb-1"><strong>Clinic Fee:</strong> ${Number(d.clinic_fee).toFixed(2)} JOD</div>
                            <div class="mb-2"><strong>CliQ Alias:</strong> <span class="font-monospace">${d.cliq_alias || '-'}</span></div>
                            <div><strong>License:</strong> ${licenseHtml}</div>
                        </div>
                    </div>
                </div>

                <div class="info-tile">
                    <div class="info-label">Professional Bio</div>
                    <p class="text-secondary mb-0 mt-1">${d.bio || 'No bio provided.'}</p>
                </div>
            `;

            document.getElementById('doctorModalFooter').innerHTML = `
                <button type="button" class="btn btn-sm btn-outline-secondary rounded-3 px-3" data-bs-dismiss="modal">Close</button>
                <div class="d-flex gap-2">
                    ${d.status !== 'rejected' ? `
                        <button type="button" class="btn btn-sm btn-outline-danger rounded-3 px-3" onclick="updateDoctorStatus(${d.id}, 'reject', this, true)">
                            <i class="bi bi-x-lg me-1"></i>Reject
                        </button>
                    ` : ''}
                    ${d.status !== 'approved' ? `
                        <button type="button" class="btn btn-sm btn-success rounded-3 px-3" onclick="updateDoctorStatus(${d.id}, 'approve', this, true)">
                            <i class="bi bi-check-lg me-1"></i>Approve Doctor
                        </button>
                    ` : ''}
                </div>
            `;

            doctorModal.show();
        } catch (err) {
            showAlert(err.message, 'danger');
        }
    }

    async function updateDoctorStatus(id, action, btn, closeModal = false) {
        if (btn) btn.disabled = true;
        try {
            const res = await apiRequest(`/doctors/${id}/${action}`, { method: 'PATCH' });
            if (closeModal) doctorModal.hide();
            showAlert(res.message, 'success');
            loadDoctors(currentPage);
        } catch (err) {
            showAlert(err.message, 'danger');
            if (btn) btn.disabled = false;
        }
    }

    loadDoctors();
</script>
@endpush