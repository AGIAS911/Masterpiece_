@extends('layouts.app')

@php
$role = $forcedRole ?? request('role', 'guardian');
if (! in_array($role, ['guardian', 'doctor', 'admin'], true)) {
$role = 'guardian';
}

$meta = [
'guardian' => [
'title' => 'Guardian Sign In',
'subtitle' => 'Monitor your child’s glucose, meals, appointments & Hero Code',
'badge' => 'Parent / Guardian',
'endpoint' => '/api/auth/login',
'canRegister' => true,
],
'doctor' => [
'title' => 'Doctor Sign In',
'subtitle' => 'Access your young patients, care plans & clinic schedule',
'badge' => 'Pediatric Specialist',
'endpoint' => '/api/auth/login',
'canRegister' => true,
],
'admin' => [
'title' => 'Admin Console Sign In',
'subtitle' => 'Manage doctors, families, plans & platform settings',
'badge' => 'Tawazun Admin',
'endpoint' => '/api/admin/login',
'canRegister' => false,
],
][$role];
@endphp

@section('title', $meta['title'] . ' — Tawazun')

@section('content')
<div class="relative flex min-h-screen flex-col justify-between overflow-hidden bg-white">
    <div class="pointer-events-none absolute -top-24 left-1/2 h-80 w-[36rem] -translate-x-1/2 rounded-full bg-indigo-100/60 blur-3xl"></div>

    <header class="relative z-10 mx-auto flex w-full max-w-5xl items-center justify-between px-6 py-6">
        <a href="{{ route('portal') }}" class="inline-flex items-center gap-2 text-sm font-bold text-slate-500 transition hover:text-indigo-600">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <path d="m15 18-6-6 6-6" />
            </svg>
            Back to Role Portal
        </a>

        <span class="rounded-full border border-indigo-100 bg-indigo-50 px-3.5 py-1.5 text-xs font-bold text-indigo-700">
            {{ $meta['badge'] }}
        </span>
    </header>

    <main class="relative z-10 mx-auto flex w-full max-w-md flex-1 flex-col justify-center px-6 py-8">
        <div class="mb-8 flex flex-col items-center text-center">
            <x-tawazun-logo size="md" />
            <h1 class="mt-5 text-2xl font-extrabold text-slate-900">{{ $meta['title'] }}</h1>
            <p class="mt-1.5 text-sm text-slate-500">{{ $meta['subtitle'] }}</p>
        </div>

        <div class="rounded-3xl border border-slate-200/80 bg-white p-7 shadow-xl shadow-indigo-100/50">
            <div id="loginError" class="mb-4 hidden rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-bold text-rose-600"></div>

            <form id="loginForm" data-role="{{ $role }}" data-endpoint="{{ $meta['endpoint'] }}" class="space-y-4">
                <div>
                    <label for="email" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">Email Address</label>
                    <input id="email" name="email" type="email" required autocomplete="email"
                        placeholder="name@example.com"
                        class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm font-medium text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
                </div>

                <div>
                    <label for="password" class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">Password</label>
                    <input id="password" name="password" type="password" required autocomplete="current-password"
                        placeholder="••••••••"
                        class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm font-medium text-slate-900 outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
                </div>

                <button id="loginSubmit" type="submit"
                    class="mt-2 w-full rounded-2xl bg-indigo-600 px-5 py-3.5 text-sm font-extrabold text-white shadow-md shadow-indigo-200 transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-60">
                    Sign In
                </button>
            </form>

            @if($meta['canRegister'])
            <div class="mt-6 border-t border-slate-100 pt-5 text-center text-sm text-slate-600">
                Don’t have an account yet?
                <a href="{{ route('register', ['role' => $role]) }}" class="font-extrabold text-indigo-600 hover:underline">
                    Create {{ $role === 'doctor' ? 'Doctor' : 'Guardian' }} Account
                </a>
            </div>
            @endif
        </div>

        <p class="mt-6 text-center text-xs font-semibold text-slate-500">
            Are you a young hero?
            <a href="{{ env('KIDS_APP_URL', 'http://localhost:5173') }}" class="font-bold text-indigo-600 hover:underline">
                Enter with your Hero Code
            </a>
        </p>
    </main>

    <footer class="relative z-10 py-5 text-center text-xs font-medium text-slate-400">
        &copy; {{ date('Y') }} Tawazun Pediatric Diabetes Platform
    </footer>
</div>

<script>
    const loginForm = document.getElementById('loginForm');
    const loginError = document.getElementById('loginError');
    const loginSubmit = document.getElementById('loginSubmit');
    const expectedRole = loginForm.dataset.role;
    const endpoint = loginForm.dataset.endpoint;

    loginForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        loginError.classList.add('hidden');
        loginSubmit.disabled = true;
        loginSubmit.textContent = 'Signing in...';

        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                },
                body: JSON.stringify({
                    email: document.getElementById('email').value.trim(),
                    password: document.getElementById('password').value,
                    device_name: 'web-portal',
                }),
            });

            const data = await response.json().catch(() => ({}));

            if (!response.ok) {
                const firstErr = data.errors ? Object.values(data.errors)[0]?.[0] : null;
                throw new Error(firstErr || data.message || 'Sign in failed. Please check your credentials.');
            }

            const account = data.user || data.admin || {};
            const actualRole = expectedRole === 'admin' ? 'admin' : account.primary_role;

            if (expectedRole !== 'admin' && actualRole !== expectedRole) {
                throw new Error(`This account is registered as "${actualRole}". Please sign in from the matching role portal.`);
            }

            localStorage.setItem('tawazun_token', data.token);
            localStorage.setItem('tawazun_role', actualRole);
            localStorage.setItem('tawazun_user', JSON.stringify(account));

            const redirects = {
                guardian: '/guardian/dashboard',
                doctor: '/doctor/dashboard',
                admin: '/admin/dashboard',
            };

            window.location.href = redirects[actualRole] || '/portal';
        } catch (err) {
            loginError.textContent = err.message;
            loginError.classList.remove('hidden');
        } finally {
            loginSubmit.disabled = false;
            loginSubmit.textContent = 'Sign In';
        }
    });
</script>
@endsection