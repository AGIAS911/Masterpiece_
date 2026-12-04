<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Tawazun</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #0f172a 0%, #134e4a 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            position: relative;
            overflow: hidden;
        }
        body::before,
        body::after {
            content: '';
            position: fixed;
            border-radius: 50%;
            pointer-events: none;
            z-index: 0;
        }
        body::before {
            width: 460px;
            height: 460px;
            background: radial-gradient(circle, rgba(20, 184, 166, 0.22) 0%, rgba(20, 184, 166, 0) 70%);
            top: -140px;
            right: -100px;
        }
        body::after {
            width: 380px;
            height: 380px;
            background: radial-gradient(circle, rgba(56, 189, 248, 0.14) 0%, rgba(56, 189, 248, 0) 70%);
            bottom: -120px;
            left: -80px;
        }
        .login-wrapper {
            width: 100%;
            max-width: 440px;
            position: relative;
            z-index: 1;
        }
        .login-card {
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 1.25rem;
            background: #ffffff;
            box-shadow: 0 25px 55px -12px rgba(0, 0, 0, 0.45);
            overflow: hidden;
        }
        .login-top-accent {
            height: 5px;
            background: linear-gradient(90deg, #0d9488 0%, #14b8a6 50%, #38bdf8 100%);
        }
        .brand-icon {
            width: 56px;
            height: 56px;
            border-radius: 1rem;
            background: linear-gradient(135deg, #0f172a 0%, #134e4a 100%);
            color: #2dd4bf;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.6rem;
            box-shadow: 0 10px 20px -5px rgba(13, 148, 136, 0.35);
        }
        .input-group-clean .input-group-text {
            background-color: #f8fafc;
            border-color: #e2e8f0;
            color: #64748b;
            border-radius: 0.65rem 0 0 0.65rem;
        }
        .input-group-clean .form-control {
            background-color: #f8fafc;
            border-color: #e2e8f0;
            padding: 0.65rem 0.85rem;
            font-size: 0.94rem;
            color: #0f172a;
        }
        .input-group-clean .form-control:focus {
            background-color: #ffffff;
            border-color: #0d9488;
            box-shadow: 0 0 0 0.2rem rgba(13, 148, 136, 0.15);
        }
        .input-group-clean .btn-toggle-pass {
            background-color: #f8fafc;
            border-color: #e2e8f0;
            color: #64748b;
            border-radius: 0 0.65rem 0.65rem 0;
        }
        .input-group-clean .btn-toggle-pass:hover {
            color: #0f172a;
            background-color: #f1f5f9;
        }
        .btn-teal {
            background: linear-gradient(135deg, #0d9488 0%, #0f766e 100%);
            border: none;
            color: #ffffff;
            border-radius: 0.65rem;
            padding: 0.72rem 1rem;
            font-weight: 600;
            transition: transform 0.15s ease, box-shadow 0.15s ease, opacity 0.15s ease;
        }
        .btn-teal:hover {
            color: #ffffff;
            transform: translateY(-1px);
            box-shadow: 0 10px 20px -6px rgba(13, 148, 136, 0.5);
        }
        .btn-teal:disabled {
            opacity: 0.75;
            transform: none;
        }
        .security-note {
            background-color: #f8fafc;
            border-top: 1px solid #f1f5f9;
            color: #64748b;
            font-size: 0.78rem;
        }
    </style>
</head>
<body>
    <div class="login-wrapper">
        <div class="card login-card">
            <div class="login-top-accent"></div>

            <div class="card-body p-4 p-sm-5">
                <div class="text-center mb-4">
                    <div class="brand-icon mb-3">
                        <i class="bi bi-heart-pulse-fill"></i>
                    </div>
                    <h4 class="fw-bold text-dark mb-1">
                        Tawazun<span style="color: #0d9488;">Admin</span>
                    </h4>
                    <p class="text-muted small mb-0">Sign in to manage platform operations</p>
                </div>

                <div id="errorBox" class="alert alert-danger d-none align-items-center gap-2 py-2 px-3 small rounded-3 mb-3" role="alert">
                    <i class="bi bi-exclamation-circle-fill flex-shrink-0"></i>
                    <span id="errorText"></span>
                </div>

                <form id="loginForm">
                    <div class="mb-3">
                        <label for="email" class="form-label small fw-semibold text-secondary">Email Address</label>
                        <div class="input-group input-group-clean">
                            <span class="input-group-text border-end-0">
                                <i class="bi bi-envelope"></i>
                            </span>
                            <input
                                type="email"
                                class="form-control border-start-0 rounded-end-3"
                                id="email"
                                value="admin@tawazun.app"
                                placeholder="admin@tawazun.app"
                                autocomplete="email"
                                required
                            >
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="password" class="form-label small fw-semibold text-secondary">Password</label>
                        <div class="input-group input-group-clean">
                            <span class="input-group-text border-end-0">
                                <i class="bi bi-lock"></i>
                            </span>
                            <input
                                type="password"
                                class="form-control border-start-0 border-end-0"
                                id="password"
                                placeholder="Enter your password"
                                autocomplete="current-password"
                                required
                            >
                            <button class="btn btn-toggle-pass border-start-0" type="button" id="togglePasswordBtn" aria-label="Toggle password visibility">
                                <i class="bi bi-eye" id="togglePasswordIcon"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" id="submitBtn" class="btn btn-teal w-100 d-flex align-items-center justify-content-center gap-2">
                        <span id="submitBtnText">Sign In to Portal</span>
                        <i class="bi bi-arrow-right" id="submitBtnIcon"></i>
                    </button>
                </form>
            </div>

            <div class="security-note px-4 py-3 d-flex align-items-center justify-content-between">
                <span><i class="bi bi-shield-lock-fill text-success me-1"></i>Sanctum Token Auth</span>
                <span>Tawazun Control v1.0</span>
            </div>
        </div>
    </div>

    <script>
        if (localStorage.getItem('tawazun_admin_token')) {
            window.location.href = "{{ route('admin.ui.dashboard') }}";
        }

        const passwordInput = document.getElementById('password');
        const togglePasswordBtn = document.getElementById('togglePasswordBtn');
        const togglePasswordIcon = document.getElementById('togglePasswordIcon');

        togglePasswordBtn.addEventListener('click', () => {
            const isHidden = passwordInput.type === 'password';
            passwordInput.type = isHidden ? 'text' : 'password';
            togglePasswordIcon.className = isHidden ? 'bi bi-eye-slash' : 'bi bi-eye';
        });

        document.getElementById('loginForm').addEventListener('submit', async (e) => {
            e.preventDefault();

            const errorBox = document.getElementById('errorBox');
            const errorText = document.getElementById('errorText');
            const submitBtn = document.getElementById('submitBtn');
            const submitBtnText = document.getElementById('submitBtnText');
            const submitBtnIcon = document.getElementById('submitBtnIcon');

            errorBox.classList.add('d-none');
            errorBox.classList.remove('d-flex');
            submitBtn.disabled = true;
            submitBtnText.textContent = 'Signing in...';
            submitBtnIcon.className = 'spinner-border spinner-border-sm';

            try {
                const response = await fetch('/api/admin/login', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        email: document.getElementById('email').value.trim(),
                        password: passwordInput.value,
                        device_name: 'admin-web'
                    })
                });

                const data = await response.json();

                if (!response.ok) {
                    throw new Error(data.message || 'Login failed.');
                }

                localStorage.setItem('tawazun_admin_token', data.token);
                localStorage.setItem('tawazun_admin_user', JSON.stringify(data.user));
                window.location.href = "{{ route('admin.ui.dashboard') }}";
            } catch (err) {
                errorText.textContent = err.message;
                errorBox.classList.remove('d-none');
                errorBox.classList.add('d-flex');
                submitBtn.disabled = false;
                submitBtnText.textContent = 'Sign In to Portal';
                submitBtnIcon.className = 'bi bi-arrow-right';
            }
        });
    </script>
</body>
</html>