@extends('admin.layouts.app')

@section('title', 'Users')
@section('page_title', 'Users Management')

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
        .filter-bar {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 1rem;
            padding: 1.15rem 1.35rem;
        }
        .filter-pills .btn {
            border-radius: 999px;
            font-size: 0.8rem;
            font-weight: 500;
            padding: 0.35rem 0.9rem;
            border: 1px solid #e2e8f0;
            color: #475569;
            background: #f8fafc;
        }
        .filter-pills .btn.active {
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
                    <i class="bi bi-people me-1"></i> Accounts & Access
                </span>
                <span class="small text-white-50" id="totalUsersBadge">0 users</span>
            </div>
            <h4 class="fw-bold mb-1">Users Directory & Moderation</h4>
            <p class="mb-0 text-white-50 small">Inspect guardians, patients, and specialists, review linked profiles, and manage account access.</p>
        </div>
        <button id="refreshBtn" class="btn btn-sm btn-light text-dark fw-semibold px-3 py-2 rounded-3" onclick="loadUsers(currentPage)">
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
                    <input type="text" id="searchInput" class="form-control border-start-0 ps-0" placeholder="Search by name, email, or phone...">
                    <button class="btn btn-dark px-3" type="button" onclick="loadUsers(1)">Search</button>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="filter-pills d-flex flex-wrap gap-2" id="rolePills">
                    <button type="button" class="btn active" data-role="" onclick="selectRole('', this)">All Roles</button>
                    <button type="button" class="btn" data-role="guardian" onclick="selectRole('guardian', this)">Guardians</button>
                    <button type="button" class="btn" data-role="patient" onclick="selectRole('patient', this)">Patients</button>
                    <button type="button" class="btn" data-role="doctor" onclick="selectRole('doctor', this)">Doctors</button>
                </div>
                <input type="hidden" id="roleFilter" value="">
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
                        <th>User</th>
                        <th>Phone</th>
                        <th>Role</th>
                        <th>Registered</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody id="usersBody">
                    <tr>
                        <td colspan="6" class="text-center text-muted py-5">
                            <div class="spinner-border spinner-border-sm text-secondary me-2"></div>
                            Loading users...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div id="usersPagination" class="d-flex flex-wrap justify-content-between align-items-center gap-2 px-4 py-3 border-top bg-light bg-opacity-50 small"></div>
    </div>

    <div class="modal fade modal-clean" id="userModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header border-bottom px-4 py-3">
                    <h6 class="modal-title fw-bold text-dark mb-0">
                        <i class="bi bi-person-vcard text-primary me-2"></i>User Account Details
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4 small" id="userModalBody"></div>
                <div class="modal-footer bg-light px-4 py-3 border-top d-flex justify-content-between" id="userModalFooter"></div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    let currentPage = 1;
    const userModal = new bootstrap.Modal(document.getElementById('userModal'));

    function getInitials(name) {
        if (!name) return 'NA';
        const parts = name.replace(/^Dr\.\s*/i, '').trim().split(/\s+/);
        return parts.slice(0, 2).map(p => p[0].toUpperCase()).join('');
    }

    function roleStyle(role) {
        if (role === 'doctor') {
            return {
                avatarBg: 'bg-success-subtle text-success',
                badge: '<span class="badge bg-success-subtle text-success border border-success-subtle fw-medium px-2 py-1"><i class="bi bi-person-badge me-1"></i>Doctor</span>'
            };
        }
        if (role === 'guardian') {
            return {
                avatarBg: 'bg-info-subtle text-info-emphasis',
                badge: '<span class="badge bg-info-subtle text-info-emphasis border border-info-subtle fw-medium px-2 py-1"><i class="bi bi-people me-1"></i>Guardian</span>'
            };
        }
        return {
            avatarBg: 'bg-primary-subtle text-primary',
            badge: '<span class="badge bg-primary-subtle text-primary border border-primary-subtle fw-medium px-2 py-1"><i class="bi bi-heart-pulse me-1"></i>Patient</span>'
        };
    }

    function statusBadge(isActive) {
        if (isActive) {
            return '<span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle px-2 py-1"><span class="status-dot bg-success"></span>Active</span>';
        }
        return '<span class="badge rounded-pill bg-danger-subtle text-danger border border-danger-subtle px-2 py-1"><span class="status-dot bg-danger"></span>Suspended</span>';
    }

    function selectRole(role, btn) {
        document.getElementById('roleFilter').value = role;
        document.querySelectorAll('#rolePills .btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        loadUsers(1);
    }

    function resetFilters() {
        document.getElementById('searchInput').value = '';
        document.getElementById('roleFilter').value = '';
        document.querySelectorAll('#rolePills .btn').forEach(b => {
            b.classList.toggle('active', b.dataset.role === '');
        });
        loadUsers(1);
    }

    document.getElementById('searchInput').addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            loadUsers(1);
        }
    });

    async function loadUsers(page = 1) {
        currentPage = page;
        const search = document.getElementById('searchInput').value.trim();
        const role = document.getElementById('roleFilter').value;

        const params = new URLSearchParams({ page });
        if (search) params.append('search', search);
        if (role) params.append('role', role);

        const refreshIcon = document.getElementById('refreshIcon');
        const refreshBtn = document.getElementById('refreshBtn');
        refreshIcon.classList.add('spin-icon');
        refreshBtn.disabled = true;

        try {
            const res = await apiRequest(`/users?${params.toString()}`);
            if (!res) return;

            document.getElementById('totalUsersBadge').textContent = `${res.total} ${res.total === 1 ? 'user' : 'users'}`;

            const body = document.getElementById('usersBody');
            if (!res.data || res.data.length === 0) {
                body.innerHTML = `
                    <tr>
                        <td colspan="6" class="text-center text-muted py-5">
                            <i class="bi bi-people fs-2 text-secondary d-block mb-2"></i>
                            <div class="fw-semibold text-dark">No users matched your filter</div>
                            <div class="small">Try adjusting your search keywords or role filter.</div>
                        </td>
                    </tr>
                `;
            } else {
                body.innerHTML = res.data.map(user => {
                    const style = roleStyle(user.primary_role);
                    const regDate = user.register_date ? user.register_date.substring(0, 10) : '-';

                    return `
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="avatar-circle ${style.avatarBg}">
                                        ${getInitials(user.name)}
                                    </div>
                                    <div>
                                        <div class="fw-semibold text-dark">${user.name}</div>
                                        <div class="text-muted" style="font-size: 0.78rem;">${user.email}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="text-nowrap text-dark font-monospace">${user.phone_number || '<span class="text-muted">-</span>'}</td>
                            <td class="text-nowrap">${style.badge}</td>
                            <td class="text-nowrap text-muted">${regDate}</td>
                            <td class="text-nowrap">${statusBadge(user.is_active)}</td>
                            <td class="text-end text-nowrap">
                                <button class="btn btn-sm btn-light border rounded-3 px-2 me-1" onclick="viewUser(${user.id})">
                                    <i class="bi bi-eye me-1"></i>View
                                </button>
                                <button class="btn btn-sm rounded-3 px-2 ${user.is_active ? 'btn-outline-danger' : 'btn-outline-success'}" onclick="toggleUserStatus(${user.id}, this)">
                                    <i class="bi ${user.is_active ? 'bi-slash-circle' : 'bi-check-circle'} me-1"></i>${user.is_active ? 'Suspend' : 'Activate'}
                                </button>
                            </td>
                        </tr>
                    `;
                }).join('');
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
        const container = document.getElementById('usersPagination');
        container.innerHTML = `
            <span class="text-muted">Showing page <strong class="text-dark">${res.current_page}</strong> of <strong class="text-dark">${res.last_page}</strong> (${res.total} total)</span>
            <div class="btn-group btn-group-sm">
                <button class="btn btn-outline-secondary rounded-start-3 px-3" ${res.current_page <= 1 ? 'disabled' : ''} onclick="loadUsers(${res.current_page - 1})">
                    <i class="bi bi-chevron-left me-1"></i>Previous
                </button>
                <button class="btn btn-outline-secondary rounded-end-3 px-3" ${res.current_page >= res.last_page ? 'disabled' : ''} onclick="loadUsers(${res.current_page + 1})">
                    Next<i class="bi bi-chevron-right ms-1"></i>
                </button>
            </div>
        `;
    }

    async function viewUser(id) {
        try {
            const res = await apiRequest(`/users/${id}`);
            if (!res) return;

            const u = res.user;
            const style = roleStyle(u.primary_role);
            let extraHtml = '';

            if (u.patient) {
                const p = u.patient;
                const modeBadge = p.ui_mode === 'kids'
                    ? '<span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">Kids Mode</span>'
                    : '<span class="badge bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle">Adult Mode</span>';

                extraHtml += `
                    <div class="info-tile mt-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div class="info-label mb-0">Patient Medical Profile</div>
                            ${modeBadge}
                        </div>
                        <div class="row g-2">
                            <div class="col-md-4"><strong>Condition:</strong> <span class="text-capitalize">${p.health_condition}</span></div>
                            <div class="col-md-4"><strong>Diabetes Type:</strong> ${p.diabetes_type || '-'}</div>
                            <div class="col-md-4"><strong>Insulin Regimen:</strong> <span class="font-monospace">${p.insulin_regimen}</span></div>
                            <div class="col-md-4"><strong>Current Weight:</strong> ${p.current_weight ?? '-'} kg</div>
                            <div class="col-md-4"><strong>Target Weight:</strong> ${p.target_weight ?? '-'} kg</div>
                            <div class="col-md-4"><strong>Login Code:</strong> ${p.login_code ? `<span class="badge bg-dark font-monospace">${p.login_code}</span>` : '-'}</div>
                            ${p.gamification ? `
                                <div class="col-12 pt-2 mt-1 border-top">
                                    <strong>Gamification:</strong>
                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle ms-1">
                                        <i class="bi bi-star-fill me-1"></i>${p.gamification.total_xp} XP &bull; Level ${p.gamification.current_level}
                                    </span>
                                </div>
                            ` : ''}
                        </div>
                    </div>
                `;
            }

            if (u.doctor) {
                extraHtml += `
                    <div class="info-tile mt-3">
                        <div class="info-label">Doctor Summary</div>
                        <div class="row g-2">
                            <div class="col-md-4"><strong>Specialization:</strong> ${u.doctor.specialization}</div>
                            <div class="col-md-4"><strong>Experience:</strong> ${u.doctor.experience_years} yrs</div>
                            <div class="col-md-4"><strong>Verification:</strong> <span class="text-capitalize fw-semibold">${u.doctor.status}</span></div>
                        </div>
                    </div>
                `;
            }

            if (u.dependents && u.dependents.length > 0) {
                extraHtml += `
                    <div class="info-tile mt-3">
                        <div class="info-label">Linked Dependents (${u.dependents.length})</div>
                        <div class="d-flex flex-column gap-2 mt-2">
                            ${u.dependents.map(dep => `
                                <div class="d-flex justify-content-between align-items-center bg-white border rounded-3 px-3 py-2">
                                    <div>
                                        <span class="fw-semibold text-dark">Patient #${dep.id}</span>
                                        <span class="text-muted ms-2 text-capitalize">${dep.health_condition}</span>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        ${dep.login_code ? `<span class="badge bg-dark font-monospace">${dep.login_code}</span>` : ''}
                                        <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">${dep.ui_mode}</span>
                                    </div>
                                </div>
                            `).join('')}
                        </div>
                    </div>
                `;
            }

            document.getElementById('userModalBody').innerHTML = `
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 p-3 rounded-4 bg-light border mb-4">
                    <div class="d-flex align-items-center gap-3">
                        <div class="avatar-circle avatar-lg ${style.avatarBg}">
                            ${getInitials(u.name)}
                        </div>
                        <div>
                            <div class="fs-6 fw-bold text-dark">${u.name}</div>
                            <div class="text-muted">${u.email}</div>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        ${style.badge}
                        ${statusBadge(u.is_active)}
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-4">
                        <div class="info-tile">
                            <div class="info-label">Phone Number</div>
                            <div class="fw-semibold text-dark font-monospace">${u.phone_number || '-'}</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="info-tile">
                            <div class="info-label">Registered Date</div>
                            <div class="fw-semibold text-dark">${u.register_date ? u.register_date.substring(0, 10) : '-'}</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="info-tile">
                            <div class="info-label">Active Plan</div>
                            <div class="fw-semibold text-primary">${u.active_subscription?.plan?.name || 'Free Tier'}</div>
                        </div>
                    </div>
                </div>
                ${extraHtml}
            `;

            document.getElementById('userModalFooter').innerHTML = `
                <button type="button" class="btn btn-sm btn-outline-secondary rounded-3 px-3" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-sm rounded-3 px-3 ${u.is_active ? 'btn-outline-danger' : 'btn-success'}" onclick="toggleUserStatus(${u.id}, this, true)">
                    <i class="bi ${u.is_active ? 'bi-slash-circle' : 'bi-check-circle'} me-1"></i>${u.is_active ? 'Suspend Account' : 'Activate Account'}
                </button>
            `;

            userModal.show();
        } catch (err) {
            showAlert(err.message, 'danger');
        }
    }

    async function toggleUserStatus(id, btn, closeModal = false) {
        if (btn) btn.disabled = true;
        try {
            const res = await apiRequest(`/users/${id}/toggle-status`, { method: 'PATCH' });
            if (closeModal) userModal.hide();
            showAlert(res.message, 'success');
            loadUsers(currentPage);
        } catch (err) {
            showAlert(err.message, 'danger');
            if (btn) btn.disabled = false;
        }
    }

    loadUsers();
</script>
@endpush