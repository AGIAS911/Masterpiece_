@extends('layouts.app')

@php
$role = request('role', 'guardian');
if (! in_array($role, ['guardian', 'doctor'], true)) {
$role = 'guardian';
}
@endphp

@section('title', ($role === 'doctor' ? 'Doctor Registration' : 'Guardian Registration') . ' — Tawazun')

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

        <div class="inline-flex rounded-xl border border-slate-200 bg-slate-50 p-1 text-xs font-bold">
            <a href="{{ route('register', ['role' => 'guardian']) }}"
                class="rounded-lg px-3.5 py-1.5 transition {{ $role === 'guardian' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 hover:text-indigo-600' }}">
                Guardian
            </a>
            <a href="{{ route('register', ['role' => 'doctor']) }}"
                class="rounded-lg px-3.5 py-1.5 transition {{ $role === 'doctor' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 hover:text-indigo-600' }}">
                Doctor
            </a>
        </div>
    </header>

    <main class="relative z-10 mx-auto flex w-full max-w-xl flex-1 flex-col justify-center px-6 py-6">
        <div class="mb-7 flex flex-col items-center text-center">
            <x-tawazun-logo size="md" />
            <h1 class="mt-4 text-2xl font-extrabold text-slate-900">
                {{ $role === 'doctor' ? 'Register as a Pediatric Specialist' : 'Create a Guardian Account' }}
            </h1>
            <p class="mt-1.5 text-sm text-slate-500">
                {{ $role === 'doctor'
                    ? 'Submit your clinic details for admin verification and start supporting diabetic children.'
                    : 'Set up your parent account, then add your child to generate their Hero Login Code.' }}
            </p>
        </div>

        <div class="rounded-3xl border border-slate-200/80 bg-white p-7 shadow-xl shadow-indigo-100/50">
            <div id="registerError" class="mb-4 hidden rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-bold text-rose-600"></div>
            <div id="registerSuccess" class="mb-4 hidden rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-bold text-emerald-700"></div>

            <form id="registerForm" data-role="{{ $role }}" class="space-y-4">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">Full Name</label>
                        <input name="name" type="text" required placeholder="e.g. Dr. Ahmad / Lina"
                            class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm font-medium text-slate-900 outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">Phone Number</label>
                        <input name="phone_number" type="text" required placeholder="07XXXXXXXX"
                            class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm font-medium text-slate-900 outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
                    </div>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">Email Address</label>
                    <input name="email" type="email" required placeholder="name@example.com"
                        class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm font-medium text-slate-900 outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">Password</label>
                        <input name="password" type="password" required minlength="8" placeholder="Min. 8 characters"
                            class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm font-medium text-slate-900 outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">Confirm Password</label>
                        <input name="password_confirmation" type="password" required minlength="8" placeholder="Repeat password"
                            class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm font-medium text-slate-900 outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
                    </div>
                </div>

                @if($role === 'doctor')
                <div class="border-t border-slate-100 pt-4">
                    <p class="mb-3 text-xs font-extrabold uppercase tracking-wider text-indigo-600">Clinic &amp; Specialist Details</p>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">Specialization</label>
                            <input name="specialization" type="text" required placeholder="Pediatric Endocrinology"
                                class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm font-medium text-slate-900 outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">Experience (Years)</label>
                            <input name="experience_years" type="number" min="0" max="70" required placeholder="5"
                                class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm font-medium text-slate-900 outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
                        </div>
                    </div>

                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">Consultation Mode</label>
                            <select id="consultationMode" name="consultation_mode" required
                                class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-medium text-slate-900 outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
                                <option value="both">Both (Online &amp; Clinic)</option>
                                <option value="clinic_only">Clinic Only</option>
                                <option value="online_only">Online Only</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">CliQ Alias (Optional)</label>
                            <input name="cliq_alias" type="text" placeholder="DR.AHMAD"
                                class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm font-medium text-slate-900 outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
                        </div>
                    </div>

                    <div id="clinicAddressWrap" class="mt-4">
                        <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">Clinic Address</label>
                        <input id="clinicAddress" name="clinic_address" type="text" required placeholder="Amman, Jordan..."
                            class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm font-medium text-slate-900 outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
                    </div>

                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">Online Fee (JOD)</label>
                            <input name="online_fee" type="number" step="0.5" min="0" placeholder="20"
                                class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm font-medium text-slate-900 outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">Clinic Fee (JOD)</label>
                            <input name="clinic_fee" type="number" step="0.5" min="0" placeholder="30"
                                class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm font-medium text-slate-900 outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100">
                        </div>
                    </div>

                    <div class="mt-4">
                        <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">Medical License (JPG, PNG, or PDF)</label>
                        <input name="license_image" type="file" accept=".jpg,.jpeg,.png,.pdf"
                            class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-xs font-medium text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-indigo-700 hover:file:bg-indigo-100">
                    </div>

                    <div class="mt-4">
                        <label class="mb-1.5 block text-xs font-bold uppercase tracking-wide text-slate-600">Short Bio (Optional)</label>
                        <textarea name="bio" rows="2" placeholder="Brief experience with pediatric diabetes..."
                            class="w-full rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-900 outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100"></textarea>
                    </div>
                </div>
                @endif

                <button id="registerSubmit" type="submit"
                    class="mt-2 w-full rounded-2xl bg-indigo-600 px-5 py-3.5 text-sm font-extrabold text-white shadow-md shadow-indigo-200 transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-60">
                    {{ $role === 'doctor' ? 'Submit Doctor Application' : 'Create Guardian Account' }}
                </button>
            </form>

            <div class="mt-6 border-t border-slate-100 pt-5 text-center text-sm text-slate-600">
                Already have an account?
                <a href="{{ route('login', ['role' => $role]) }}" class="font-extrabold text-indigo-600 hover:underline">
                    Sign In
                </a>
            </div>
        </div>
    </main>

    <footer class="relative z-10 py-5 text-center text-xs font-medium text-slate-400">
        &copy; {{ date('Y') }} Tawazun Pediatric Diabetes Platform
    </footer>
</div>

<script>
    const registerForm = document.getElementById('registerForm');
    const role = registerForm.dataset.role;
    const registerError = document.getElementById('registerError');
    const registerSuccess = document.getElementById('registerSuccess');
    const registerSubmit = document.getElementById('registerSubmit');

    const modeSelect = document.getElementById('consultationMode');
    const clinicAddressWrap = document.getElementById('clinicAddressWrap');
    const clinicAddressInput = document.getElementById('clinicAddress');

    if (modeSelect) {
        const toggleClinicAddress = () => {
            const isOnlineOnly = modeSelect.value === 'online_only';
            clinicAddressWrap.classList.toggle('hidden', isOnlineOnly);
            clinicAddressInput.required = !isOnlineOnly;
        };
        modeSelect.addEventListener('change', toggleClinicAddress);
        toggleClinicAddress();
    }

    registerForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        registerError.classList.add('hidden');
        registerSuccess.classList.add('hidden');
        registerSubmit.disabled = true;
        const originalText = registerSubmit.textContent;
        registerSubmit.textContent = 'Submitting...';

        try {
            const endpoint = role === 'doctor' ? '/api/auth/register/doctor' : '/api/auth/register/guardian';
            const formData = new FormData(registerForm);
            formData.append('device_name', 'web-portal');

            const response = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json'
                },
                body: formData,
            });

            const data = await response.json().catch(() => ({}));

            if (!response.ok) {
                const firstErr = data.errors ? Object.values(data.errors)[0]?.[0] : null;
                throw new Error(firstErr || data.message || 'Registration failed.');
            }

            localStorage.setItem('tawazun_token', data.token);
            localStorage.setItem('tawazun_role', role);
            localStorage.setItem('tawazun_user', JSON.stringify(data.user));

            registerSuccess.textContent = data.message || 'Account created! Redirecting...';
            registerSuccess.classList.remove('hidden');

            setTimeout(() => {
                window.location.href = role === 'doctor' ? '/doctor/dashboard' : '/guardian/dashboard';
            }, 800);
        } catch (err) {
            registerError.textContent = err.message;
            registerError.classList.remove('hidden');
        } finally {
            registerSubmit.disabled = false;
            registerSubmit.textContent = originalText;
        }
    });
</script>
@endsection