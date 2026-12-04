<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin Panel') - Tawazun</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --sidebar-width: 264px;
            --sidebar-bg: #0f172a;
            --sidebar-border: rgba(148, 163, 184, 0.12);
            --accent-teal: #14b8a6;
            --accent-teal-dark: #0d9488;
        }
        body {
            background-color: #f1f5f9;
            color: #0f172a;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            overflow-x: hidden;
        }
        .sidebar {
            width: var(--sidebar-width);
            height: 100vh;
            background: linear-gradient(180deg, #0f172a 0%, #0b1324 100%);
            color: #e2e8f0;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1040;
            border-right: 1px solid var(--sidebar-border);
            transition: transform 0.25s ease;
        }
        .sidebar-brand {
            padding: 1.2rem 1.35rem;
            border-bottom: 1px solid var(--sidebar-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .brand-logo {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            text-decoration: none;
            color: #ffffff;
        }
        .brand-mark {
            width: 38px;
            height: 38px;
            border-radius: 0.75rem;
            background: linear-gradient(135deg, #0d9488 0%, #14b8a6 100%);
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.15rem;
            box-shadow: 0 8px 18px -6px rgba(20, 184, 166, 0.55);
            flex-shrink: 0;
        }
        .brand-text {
            font-size: 1.15rem;
            font-weight: 700;
            letter-spacing: -0.01em;
            line-height: 1.1;
        }
        .brand-text span {
            color: #2dd4bf;
        }
        .brand-sub {
            font-size: 0.7rem;
            color: #64748b;
            font-weight: 500;
            letter-spacing: 0.03em;
            text-transform: uppercase;
        }
        .sidebar-nav {
            padding: 1rem 0.85rem;
            overflow-y: auto;
        }
        .nav-section-label {
            font-size: 0.68rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #64748b;
            padding: 0.75rem 0.75rem 0.4rem;
        }
        .sidebar .nav-link {
            color: #94a3b8;
            padding: 0.68rem 0.9rem;
            margin-bottom: 0.25rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-size: 0.9rem;
            font-weight: 500;
            border-radius: 0.7rem;
            position: relative;
            transition: all 0.16s ease;
        }
        .sidebar .nav-link i {
            font-size: 1.05rem;
            width: 20px;
            text-align: center;
            transition: color 0.16s ease;
        }
        .sidebar .nav-link:hover {
            color: #f8fafc;
            background-color: rgba(255, 255, 255, 0.06);
        }
        .sidebar .nav-link.active {
            color: #ffffff;
            background: linear-gradient(90deg, rgba(20, 184, 166, 0.2) 0%, rgba(20, 184, 166, 0.06) 100%);
            box-shadow: inset 3px 0 0 #14b8a6;
        }
        .sidebar .nav-link.active i {
            color: #2dd4bf;
        }
        .sidebar-footer {
            padding: 1rem;
            border-top: 1px solid var(--sidebar-border);
            background: rgba(15, 23, 42, 0.6);
        }
        .admin-mini-card {
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid var(--sidebar-border);
            border-radius: 0.8rem;
            padding: 0.7rem 0.8rem;
            margin-bottom: 0.75rem;
        }
        .admin-avatar {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: linear-gradient(135deg, #0d9488 0%, #0284c7 100%);
            color: #ffffff;
            font-size: 0.78rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .btn-logout {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.25);
            color: #fca5a5;
            border-radius: 0.65rem;
            font-weight: 600;
            font-size: 0.84rem;
            padding: 0.5rem 0.75rem;
            transition: all 0.15s ease;
        }
        .btn-logout:hover {
            background: #dc2626;
            border-color: #dc2626;
            color: #ffffff;
        }
        .main-content {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
            transition: margin-left 0.25s ease;
        }
        .topbar {
            position: sticky;
            top: 0;
            z-index: 1020;
            background-color: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid #e2e8f0;
            padding: 0.85rem 1.75rem;
        }
        .topbar-breadcrumb {
            font-size: 0.74rem;
            color: #64748b;
            line-height: 1.2;
        }
        .topbar-title {
            font-size: 1.05rem;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.25;
        }
        .admin-pill {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 999px;
            padding: 0.3rem 0.85rem 0.3rem 0.35rem;
            display: inline-flex;
            align-items: center;
            gap: 0.55rem;
        }
        .admin-pill-avatar {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            background: #0f172a;
            color: #2dd4bf;
            font-size: 0.72rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .live-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background-color: #10b981;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.2);
            display: inline-block;
        }
        .sidebar-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.55);
            backdrop-filter: blur(2px);
            z-index: 1035;
            display: none;
        }
        .sidebar-backdrop.show {
            display: block;
        }
        .stat-card,
        .card-clean {
            border: 1px solid #e2e8f0;
            border-radius: 1rem;
            background: #ffffff;
        }
        .alert-modern {
            border-radius: 0.85rem;
            border-width: 1px;
            box-shadow: 0 8px 20px -10px rgba(15, 23, 42, 0.12);
        }
        @media (max-width: 991.98px) {
            .sidebar {
                transform: translateX(-100%);
            }
            .sidebar.open {
                transform: translateX(0);
            }
            .main-content {
                margin-left: 0;
            }
            .topbar {
                padding: 0.8rem 1rem;
            }
        }
    </style>
</head>
<body>
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    <aside class="sidebar d-flex flex-column" id="adminSidebar">
        <div class="sidebar-brand">
            <a href="{{ route('admin.ui.dashboard') }}" class="brand-logo">
                <div class="brand-mark">
                    <i class="bi bi-heart-pulse-fill"></i>
                </div>
                <div>
                    <div class="brand-text">Tawazun<span>Admin</span></div>
                    <div class="brand-sub">Control Panel</div>
                </div>
            </a>
            <button type="button" class="btn btn-sm btn-link text-secondary d-lg-none p-1" id="closeSidebarBtn" aria-label="Close navigation">
                <i class="bi bi-x-lg fs-5"></i>
            </button>
        </div>

        <nav class="nav flex-column flex-grow-1 sidebar-nav">
            <div class="nav-section-label pt-1">Overview</div>
            <a class="nav-link {{ request()->routeIs('admin.ui.dashboard') ? 'active' : '' }}" href="{{ route('admin.ui.dashboard') }}">
                <i class="bi bi-speedometer2"></i>
                <span>Dashboard</span>
            </a>

            <div class="nav-section-label">Directory & Access</div>
            <a class="nav-link {{ request()->routeIs('admin.ui.doctors') ? 'active' : '' }}" href="{{ route('admin.ui.doctors') }}">
                <i class="bi bi-person-badge"></i>
                <span>Doctors</span>
            </a>
            <a class="nav-link {{ request()->routeIs('admin.ui.users') ? 'active' : '' }}" href="{{ route('admin.ui.users') }}">
                <i class="bi bi-people"></i>
                <span>Users</span>
            </a>

            <div class="nav-section-label">Monetization</div>
            <a class="nav-link {{ request()->routeIs('admin.ui.plans') ? 'active' : '' }}" href="{{ route('admin.ui.plans') }}">
                <i class="bi bi-box-seam"></i>
                <span>Subscription Plans</span>
            </a>
            <a class="nav-link {{ request()->routeIs('admin.ui.payments') ? 'active' : '' }}" href="{{ route('admin.ui.payments') }}">
                <i class="bi bi-credit-card"></i>
                <span>Payments & Subs</span>
            </a>
        </nav>

        <div class="sidebar-footer">
            <div class="admin-mini-card d-flex align-items-center gap-2">
                <div class="admin-avatar" id="sidebarAdminInitials">AD</div>
                <div class="overflow-hidden">
                    <div class="text-white fw-semibold small text-truncate" id="sidebarAdminName">Tawazun Admin</div>
                    <div class="text-secondary text-truncate" style="font-size: 0.72rem;" id="sidebarAdminEmail">admin@tawazun.app</div>
                </div>
            </div>
            <button id="logoutBtn" class="btn btn-logout w-100 d-flex align-items-center justify-content-center gap-2">
                <i class="bi bi-box-arrow-left"></i>
                <span>Sign Out</span>
            </button>
        </div>
    </aside>

    <div class="main-content d-flex flex-column">
        <header class="topbar d-flex justify-content-between align-items-center gap-3">
            <div class="d-flex align-items-center gap-3">
                <button type="button" class="btn btn-sm btn-light border rounded-3 d-lg-none px-2 py-1" id="openSidebarBtn" aria-label="Open navigation">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div>
                    <div class="topbar-breadcrumb">Admin Portal / @yield('title', 'Dashboard')</div>
                    <div class="topbar-title">@yield('page_title', 'Dashboard')</div>
                </div>
            </div>

            <div class="d-flex align-items-center gap-3">
                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-2 d-none d-sm-inline-flex align-items-center gap-2 fw-medium">
                    <span class="live-dot"></span>
                    <span>API Connected</span>
                </span>
                <div class="admin-pill">
                    <span class="admin-pill-avatar" id="topbarAdminInitials">AD</span>
                    <span class="small fw-semibold text-dark d-none d-md-inline" id="adminNameDisplay">Admin</span>
                </div>
            </div>
        </header>

        <main class="p-3 p-md-4 flex-grow-1">
            <div id="alertContainer"></div>
            @yield('content')
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const API_BASE = '/api/admin';
        const LOGIN_URL = "{{ route('admin.ui.login') }}";

        function getToken() {
            return localStorage.getItem('tawazun_admin_token');
        }

        if (!getToken()) {
            window.location.href = LOGIN_URL;
        }

        function computeInitials(name) {
            if (!name) return 'AD';
            const parts = name.trim().split(/\s+/);
            return parts.slice(0, 2).map(p => p[0].toUpperCase()).join('');
        }

        const storedUser = localStorage.getItem('tawazun_admin_user');
        if (storedUser) {
            try {
                const parsed = JSON.parse(storedUser);
                const displayName = parsed.name || 'Admin';
                const initials = computeInitials(displayName);
                document.getElementById('adminNameDisplay').textContent = displayName;
                document.getElementById('topbarAdminInitials').textContent = initials;
                document.getElementById('sidebarAdminName').textContent = displayName;
                document.getElementById('sidebarAdminInitials').textContent = initials;
                if (parsed.email) {
                    document.getElementById('sidebarAdminEmail').textContent = parsed.email;
                }
            } catch (e) {}
        }

        const sidebarEl = document.getElementById('adminSidebar');
        const backdropEl = document.getElementById('sidebarBackdrop');

        function toggleSidebar(show) {
            sidebarEl.classList.toggle('open', show);
            backdropEl.classList.toggle('show', show);
        }

        document.getElementById('openSidebarBtn')?.addEventListener('click', () => toggleSidebar(true));
        document.getElementById('closeSidebarBtn')?.addEventListener('click', () => toggleSidebar(false));
        backdropEl.addEventListener('click', () => toggleSidebar(false));

        let alertTimer = null;
        function showAlert(message, type = 'success') {
            const container = document.getElementById('alertContainer');
            const iconMap = {
                success: 'bi-check-circle-fill',
                danger: 'bi-exclamation-triangle-fill',
                warning: 'bi-exclamation-circle-fill',
                info: 'bi-info-circle-fill'
            };
            const icon = iconMap[type] || 'bi-info-circle-fill';

            container.innerHTML = `
                <div class="alert alert-${type} alert-modern alert-dismissible fade show d-flex align-items-center gap-2 py-2 px-3 small mb-3" role="alert">
                    <i class="bi ${icon} fs-6 flex-shrink-0"></i>
                    <div class="flex-grow-1 fw-medium">${message}</div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            `;

            if (alertTimer) clearTimeout(alertTimer);
            if (type === 'success') {
                alertTimer = setTimeout(() => {
                    const alertNode = container.querySelector('.alert');
                    if (alertNode) {
                        bootstrap.Alert.getOrCreateInstance(alertNode).close();
                    }
                }, 4500);
            }
        }

        async function apiRequest(endpoint, options = {}) {
            const headers = {
                'Accept': 'application/json',
                'Authorization': `Bearer ${getToken()}`,
                ...(options.body ? { 'Content-Type': 'application/json' } : {}),
                ...(options.headers || {})
            };

            const response = await fetch(`${API_BASE}${endpoint}`, {
                ...options,
                headers
            });

            if (response.status === 401 || response.status === 403) {
                localStorage.removeItem('tawazun_admin_token');
                localStorage.removeItem('tawazun_admin_user');
                window.location.href = LOGIN_URL;
                return null;
            }

            const data = await response.json();

            if (!response.ok) {
                throw new Error(data.message || 'Request failed.');
            }

            return data;
        }

        document.getElementById('logoutBtn').addEventListener('click', async () => {
            const btn = document.getElementById('logoutBtn');
            btn.disabled = true;
            try {
                await apiRequest('/logout', { method: 'POST' });
            } catch (e) {}
            localStorage.removeItem('tawazun_admin_token');
            localStorage.removeItem('tawazun_admin_user');
            window.location.href = LOGIN_URL;
        });
    </script>
    @stack('scripts')
</body>
</html>