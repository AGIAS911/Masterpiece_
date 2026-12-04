@extends('admin.layouts.app')

@section('title', 'Subscription Plans')
@section('page_title', 'Subscription Plans')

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
            padding: 1.1rem 1.35rem;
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
        .plan-icon {
            width: 38px;
            height: 38px;
            border-radius: 0.75rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            flex-shrink: 0;
        }
        .status-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 6px;
        }
        .feature-chip {
            display: inline-block;
            font-size: 0.72rem;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            color: #334155;
            border-radius: 0.45rem;
            padding: 0.15rem 0.45rem;
            margin: 0.1rem 0.2rem 0.1rem 0;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
        }
        .price-cell {
            font-variant-numeric: tabular-nums;
        }
        .modal-clean .modal-content {
            border: none;
            border-radius: 1rem;
            overflow: hidden;
            box-shadow: 0 20px 45px rgba(15, 23, 42, 0.18);
        }
        .json-editor {
            background-color: #0f172a;
            color: #e2e8f0;
            border: 1px solid #1e293b;
            border-radius: 0.65rem;
            font-size: 0.82rem;
            line-height: 1.5;
        }
        .json-editor:focus {
            background-color: #0f172a;
            color: #ffffff;
            border-color: #14b8a6;
            box-shadow: 0 0 0 0.2rem rgba(20, 184, 166, 0.2);
        }
        .btn-teal {
            background-color: #0d9488;
            border-color: #0d9488;
            color: #ffffff;
        }
        .btn-teal:hover {
            background-color: #0f766e;
            border-color: #0f766e;
            color: #ffffff;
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
                    <i class="bi bi-box-seam me-1"></i> Pricing & Tiers
                </span>
                <span class="small text-white-50" id="plansSummaryBadge">0 plans</span>
            </div>
            <h4 class="fw-bold mb-1">Subscription Plans Management</h4>
            <p class="mb-0 text-white-50 small">Configure role-based tiers, adjust monthly pricing, and control feature gates dynamically.</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <button id="refreshBtn" class="btn btn-sm btn-outline-light px-3 py-2 rounded-3" onclick="loadPlans()">
                <i class="bi bi-arrow-clockwise me-1" id="refreshIcon"></i> Refresh
            </button>
            <button class="btn btn-sm btn-light text-dark fw-semibold px-3 py-2 rounded-3" onclick="openCreateModal()">
                <i class="bi bi-plus-lg me-1"></i> New Plan
            </button>
        </div>
    </div>

    <div class="filter-bar mb-4">
        <div class="row g-3 align-items-center">
            <div class="col-lg-7">
                <div class="filter-pills d-flex flex-wrap gap-2" id="rolePills">
                    <button type="button" class="btn active" data-role="" onclick="selectRoleFilter('', this)">All Roles</button>
                    <button type="button" class="btn" data-role="doctor" onclick="selectRoleFilter('doctor', this)">Doctor</button>
                    <button type="button" class="btn" data-role="guardian" onclick="selectRoleFilter('guardian', this)">Guardian</button>
                    <button type="button" class="btn" data-role="patient" onclick="selectRoleFilter('patient', this)">Patient</button>
                </div>
            </div>
            <div class="col-lg-3">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light text-muted fw-medium">
                        <i class="bi bi-toggle-on me-1"></i> Status
                    </span>
                    <select id="statusFilter" class="form-select" onchange="renderPlansTable()">
                        <option value="">All Statuses</option>
                        <option value="active">Active Only</option>
                        <option value="disabled">Disabled Only</option>
                    </select>
                </div>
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
                        <th>Plan</th>
                        <th>Target Role</th>
                        <th>Price</th>
                        <th>Duration</th>
                        <th>Features</th>
                        <th>Active Subs</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody id="plansBody">
                    <tr>
                        <td colspan="8" class="text-center text-muted py-5">
                            <div class="spinner-border spinner-border-sm text-secondary me-2"></div>
                            Loading plans...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal fade modal-clean" id="planModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header border-bottom px-4 py-3">
                    <h6 class="modal-title fw-bold text-dark mb-0">
                        <i class="bi bi-box-seam text-success me-2"></i>
                        <span id="planModalTitle">Create Subscription Plan</span>
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="planForm">
                    <div class="modal-body p-4 small">
                        <div id="modalErrorBox" class="alert alert-danger d-none py-2 px-3 small rounded-3 mb-3"></div>
                        <input type="hidden" id="planId">

                        <div class="row g-3 mb-3" id="identityRow">
                            <div class="col-md-6" id="slugGroup">
                                <label for="planSlug" class="form-label fw-semibold text-secondary">Slug</label>
                                <input type="text" id="planSlug" class="form-control form-control-sm font-monospace" placeholder="e.g. clinic_pro" required>
                            </div>
                            <div class="col-md-6" id="roleGroup">
                                <label for="planRole" class="form-label fw-semibold text-secondary">Target Role</label>
                                <select id="planRole" class="form-select form-select-sm" onchange="applyRoleTemplate()" required>
                                    <option value="doctor">Doctor</option>
                                    <option value="guardian">Guardian</option>
                                    <option value="patient">Patient</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="planName" class="form-label fw-semibold text-secondary">Plan Display Name</label>
                            <input type="text" id="planName" class="form-control form-control-sm" placeholder="e.g. Clinic Pro" required>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-6">
                                <label for="planPrice" class="form-label fw-semibold text-secondary">Price</label>
                                <div class="input-group input-group-sm">
                                    <input type="number" step="0.01" min="0" id="planPrice" class="form-control" required>
                                    <span class="input-group-text bg-light text-muted">JOD</span>
                                </div>
                            </div>
                            <div class="col-6">
                                <label for="planDuration" class="form-label fw-semibold text-secondary">Duration</label>
                                <div class="input-group input-group-sm">
                                    <input type="number" min="1" id="planDuration" class="form-control" value="30" required>
                                    <span class="input-group-text bg-light text-muted">Days</span>
                                </div>
                            </div>
                        </div>

                        <div class="mb-1">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label for="planFeatures" class="form-label fw-semibold text-secondary mb-0">Features Configuration (JSON)</label>
                                <button type="button" class="btn btn-link btn-sm text-decoration-none p-0 text-success" onclick="formatFeaturesJson()">
                                    <i class="bi bi-braces me-1"></i>Format JSON
                                </button>
                            </div>
                            <textarea id="planFeatures" rows="6" class="form-control font-monospace json-editor p-3" spellcheck="false" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer bg-light px-4 py-3 border-top">
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-3 px-3" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" id="savePlanBtn" class="btn btn-sm btn-teal rounded-3 px-4 fw-semibold">
                            <i class="bi bi-check-lg me-1"></i>Save Plan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    let plansCache = [];
    let selectedRole = '';
    const planModal = new bootstrap.Modal(document.getElementById('planModal'));

    const roleTemplates = {
        doctor: { max_patients: 30, ai_brief: true, priority_listing: false },
        guardian: { max_dependents: 4, max_daily_ai_meals: 15, pdf_export: true },
        patient: { max_daily_ai_meals: 15, pdf_export: true, advanced_analytics: true }
    };

    function roleStyle(role) {
        if (role === 'doctor') {
            return {
                icon: 'bi-person-badge',
                iconBg: 'bg-success-subtle text-success',
                badge: '<span class="badge bg-success-subtle text-success border border-success-subtle fw-medium px-2 py-1">Doctor</span>'
            };
        }
        if (role === 'guardian') {
            return {
                icon: 'bi-people',
                iconBg: 'bg-info-subtle text-info-emphasis',
                badge: '<span class="badge bg-info-subtle text-info-emphasis border border-info-subtle fw-medium px-2 py-1">Guardian</span>'
            };
        }
        return {
            icon: 'bi-heart-pulse',
            iconBg: 'bg-primary-subtle text-primary',
            badge: '<span class="badge bg-primary-subtle text-primary border border-primary-subtle fw-medium px-2 py-1">Patient</span>'
        };
    }

    function statusBadge(isActive) {
        if (isActive) {
            return '<span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle px-2 py-1"><span class="status-dot bg-success"></span>Active</span>';
        }
        return '<span class="badge rounded-pill bg-secondary-subtle text-secondary border border-secondary-subtle px-2 py-1"><span class="status-dot bg-secondary"></span>Disabled</span>';
    }

    function renderFeaturesPreview(features) {
        if (!features || typeof features !== 'object') {
            return '<span class="text-muted">-</span>';
        }

        const entries = Object.entries(features);
        if (entries.length === 0) {
            return '<span class="text-muted">None</span>';
        }

        const visible = entries.slice(0, 2).map(([key, val]) => {
            const formattedVal = typeof val === 'boolean' ? (val ? 'yes' : 'no') : val;
            return `<span class="feature-chip">${key}: ${formattedVal}</span>`;
        }).join('');

        const extraCount = entries.length - 2;
        const extraBadge = extraCount > 0
            ? `<span class="badge bg-light text-muted border fw-normal">+${extraCount}</span>`
            : '';

        return `<div class="d-flex flex-wrap align-items-center">${visible}${extraBadge}</div>`;
    }

    function selectRoleFilter(role, btn) {
        selectedRole = role;
        document.querySelectorAll('#rolePills .btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        renderPlansTable();
    }

    function resetFilters() {
        selectedRole = '';
        document.getElementById('statusFilter').value = '';
        document.querySelectorAll('#rolePills .btn').forEach(b => {
            b.classList.toggle('active', b.dataset.role === '');
        });
        renderPlansTable();
    }

    function renderPlansTable() {
        const statusFilter = document.getElementById('statusFilter').value;
        const filtered = plansCache.filter(plan => {
            if (selectedRole && plan.target_role !== selectedRole) return false;
            if (statusFilter === 'active' && !plan.is_active) return false;
            if (statusFilter === 'disabled' && plan.is_active) return false;
            return true;
        });

        const body = document.getElementById('plansBody');

        if (filtered.length === 0) {
            body.innerHTML = `
                <tr>
                    <td colspan="8" class="text-center text-muted py-5">
                        <i class="bi bi-box fs-2 text-secondary d-block mb-2"></i>
                        <div class="fw-semibold text-dark">No subscription plans matched</div>
                        <div class="small">Try adjusting your filters or create a new plan.</div>
                    </td>
                </tr>
            `;
            return;
        }

        body.innerHTML = filtered.map(plan => {
            const style = roleStyle(plan.target_role);
            const priceNum = Number(plan.price);
            const priceHtml = priceNum === 0
                ? '<span class="badge bg-info-subtle text-info-emphasis border border-info-subtle px-2 py-1">Free</span>'
                : `<span class="fw-bold text-dark price-cell">${priceNum.toFixed(2)} <span class="text-muted fw-normal">JOD</span></span>`;

            return `
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <div class="plan-icon ${style.iconBg}">
                                <i class="bi ${style.icon}"></i>
                            </div>
                            <div>
                                <div class="fw-semibold text-dark">${plan.name}</div>
                                <div class="font-monospace text-muted" style="font-size: 0.76rem;">${plan.slug}</div>
                            </div>
                        </div>
                    </td>
                    <td class="text-nowrap">${style.badge}</td>
                    <td class="text-nowrap">${priceHtml}</td>
                    <td class="text-nowrap text-dark">
                        <i class="bi bi-calendar3 text-muted me-1"></i>${plan.duration} days
                    </td>
                    <td>${renderFeaturesPreview(plan.features)}</td>
                    <td class="text-nowrap">
                        <span class="badge bg-light text-dark border px-2 py-1 fw-semibold">
                            <i class="bi bi-people-fill text-muted me-1"></i>${plan.active_subscribers_count ?? 0}
                        </span>
                    </td>
                    <td class="text-nowrap">${statusBadge(plan.is_active)}</td>
                    <td class="text-end text-nowrap">
                        <button class="btn btn-sm btn-light border rounded-3 px-2 me-1" onclick="openEditModal(${plan.id})">
                            <i class="bi bi-pencil me-1"></i>Edit
                        </button>
                        <button class="btn btn-sm rounded-3 px-2 ${plan.is_active ? 'btn-outline-warning' : 'btn-outline-success'}" onclick="togglePlanStatus(${plan.id}, this)">
                            <i class="bi ${plan.is_active ? 'bi-pause-circle' : 'bi-play-circle'} me-1"></i>${plan.is_active ? 'Disable' : 'Enable'}
                        </button>
                    </td>
                </tr>
            `;
        }).join('');
    }

    async function loadPlans() {
        const refreshIcon = document.getElementById('refreshIcon');
        const refreshBtn = document.getElementById('refreshBtn');
        refreshIcon.classList.add('spin-icon');
        refreshBtn.disabled = true;

        try {
            const res = await apiRequest('/plans');
            if (!res) return;

            plansCache = res.plans || [];
            const activeCount = plansCache.filter(p => p.is_active).length;
            document.getElementById('plansSummaryBadge').textContent = `${plansCache.length} total · ${activeCount} active`;
            renderPlansTable();
        } catch (err) {
            showAlert(err.message, 'danger');
        } finally {
            refreshIcon.classList.remove('spin-icon');
            refreshBtn.disabled = false;
        }
    }

    function showModalError(message) {
        const box = document.getElementById('modalErrorBox');
        if (!message) {
            box.classList.add('d-none');
            box.textContent = '';
            return;
        }
        box.textContent = message;
        box.classList.remove('d-none');
    }

    function applyRoleTemplate() {
        if (document.getElementById('planId').value) return;
        const role = document.getElementById('planRole').value;
        document.getElementById('planFeatures').value = JSON.stringify(roleTemplates[role] || {}, null, 2);
    }

    function formatFeaturesJson() {
        showModalError('');
        const textarea = document.getElementById('planFeatures');
        try {
            const parsed = JSON.parse(textarea.value);
            textarea.value = JSON.stringify(parsed, null, 2);
        } catch (err) {
            showModalError('Invalid JSON syntax. Please check quotes, commas, and braces.');
        }
    }

    function openCreateModal() {
        showModalError('');
        document.getElementById('planModalTitle').textContent = 'Create Subscription Plan';
        document.getElementById('planId').value = '';
        document.getElementById('identityRow').classList.remove('d-none');
        document.getElementById('slugGroup').classList.remove('d-none');
        document.getElementById('roleGroup').classList.remove('d-none');
        document.getElementById('planSlug').required = true;
        document.getElementById('planRole').required = true;
        document.getElementById('planSlug').value = '';
        document.getElementById('planName').value = '';
        document.getElementById('planRole').value = 'doctor';
        document.getElementById('planPrice').value = '0';
        document.getElementById('planDuration').value = '30';
        document.getElementById('planFeatures').value = JSON.stringify(roleTemplates.doctor, null, 2);
        planModal.show();
    }

    function openEditModal(id) {
        const plan = plansCache.find(p => p.id === id);
        if (!plan) return;

        showModalError('');
        document.getElementById('planModalTitle').textContent = `Edit Plan · ${plan.slug}`;
        document.getElementById('planId').value = plan.id;
        document.getElementById('identityRow').classList.add('d-none');
        document.getElementById('slugGroup').classList.add('d-none');
        document.getElementById('roleGroup').classList.add('d-none');
        document.getElementById('planSlug').required = false;
        document.getElementById('planRole').required = false;
        document.getElementById('planName').value = plan.name;
        document.getElementById('planPrice').value = plan.price;
        document.getElementById('planDuration').value = plan.duration;
        document.getElementById('planFeatures').value = JSON.stringify(plan.features || {}, null, 2);
        planModal.show();
    }

    document.getElementById('planForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        showModalError('');

        let parsedFeatures;
        try {
            parsedFeatures = JSON.parse(document.getElementById('planFeatures').value);
            if (!parsedFeatures || typeof parsedFeatures !== 'object' || Array.isArray(parsedFeatures)) {
                throw new Error('Features must be a JSON object.');
            }
        } catch (err) {
            showModalError('Features field must be a valid JSON object (e.g. {"max_patients": 30}).');
            return;
        }

        const saveBtn = document.getElementById('savePlanBtn');
        const originalBtnHtml = saveBtn.innerHTML;
        saveBtn.disabled = true;
        saveBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Saving...';

        const planId = document.getElementById('planId').value;
        const payload = {
            name: document.getElementById('planName').value.trim(),
            price: parseFloat(document.getElementById('planPrice').value),
            duration: parseInt(document.getElementById('planDuration').value, 10),
            features: parsedFeatures
        };

        try {
            let res;
            if (planId) {
                res = await apiRequest(`/plans/${planId}`, {
                    method: 'PUT',
                    body: JSON.stringify(payload)
                });
            } else {
                payload.slug = document.getElementById('planSlug').value.trim();
                payload.target_role = document.getElementById('planRole').value;
                res = await apiRequest('/plans', {
                    method: 'POST',
                    body: JSON.stringify(payload)
                });
            }

            planModal.hide();
            showAlert(res.message, 'success');
            loadPlans();
        } catch (err) {
            showModalError(err.message);
        } finally {
            saveBtn.disabled = false;
            saveBtn.innerHTML = originalBtnHtml;
        }
    });

    async function togglePlanStatus(id, btn) {
        if (btn) btn.disabled = true;
        try {
            const res = await apiRequest(`/plans/${id}/toggle-status`, { method: 'PATCH' });
            showAlert(res.message, 'success');
            loadPlans();
        } catch (err) {
            showAlert(err.message, 'danger');
            if (btn) btn.disabled = false;
        }
    }

    loadPlans();
</script>
@endpush