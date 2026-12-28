@extends('layouts.app')

@section('content')
<div id="doctorApp"
    data-dashboard-url="{{ route('doctor.dashboard') }}"
    data-requests-url="{{ route('doctor.requests') }}"
    data-appointments-url="{{ route('doctor.appointments') }}"
    data-schedule-url="{{ route('doctor.schedule') }}"
    data-profile-url="{{ route('doctor.profile') }}"
    class="min-h-screen bg-slate-50 text-slate-900">

    <header class="sticky top-0 z-30 border-b border-slate-200/80 bg-white/90 backdrop-blur-md">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-3.5 sm:px-6">
            <div class="flex items-center gap-4">
                <a href="{{ route('landing') }}"><x-tawazun-logo size="sm" /></a>

                <nav class="flex flex-wrap items-center gap-1 rounded-xl bg-slate-100 p-1">
                    <a href="{{ route('doctor.dashboard') }}"
                        class="rounded-lg px-3.5 py-1.5 text-xs transition {{ request()->routeIs('doctor.dashboard') ? 'bg-white font-extrabold text-indigo-700 shadow-sm' : 'font-bold text-slate-600 hover:text-indigo-700' }}">
                        My Patients
                    </a>
                    <a href="{{ route('doctor.requests') }}"
                        class="inline-flex items-center gap-1.5 rounded-lg px-3.5 py-1.5 text-xs transition {{ request()->routeIs('doctor.requests') ? 'bg-white font-extrabold text-indigo-700 shadow-sm' : 'font-bold text-slate-600 hover:text-indigo-700' }}">
                        <span>Care Requests</span>
                        <span id="navPendingRequestsBadge" class="hidden rounded-full bg-amber-500 px-1.5 py-0.5 text-[10px] font-extrabold text-white">0</span>
                    </a>
                    <a href="{{ route('doctor.appointments') }}"
                        class="rounded-lg px-3.5 py-1.5 text-xs transition {{ request()->routeIs('doctor.appointments') ? 'bg-white font-extrabold text-indigo-700 shadow-sm' : 'font-bold text-slate-600 hover:text-indigo-700' }}">
                        Appointments
                    </a>
                    <a href="{{ route('doctor.schedule') }}"
                        class="rounded-lg px-3.5 py-1.5 text-xs transition {{ request()->routeIs('doctor.schedule') ? 'bg-white font-extrabold text-indigo-700 shadow-sm' : 'font-bold text-slate-600 hover:text-indigo-700' }}">
                        Schedule
                    </a>

                    <a href="{{ route('doctor.profile') }}"
                        class="rounded-lg px-3.5 py-1.5 text-xs transition {{ request()->routeIs('doctor.profile') ? 'bg-white font-extrabold text-indigo-700 shadow-sm' : 'font-bold text-slate-600 hover:text-indigo-700' }}">
                        Profile
                    </a>
                    <a href="{{ route('doctor.plans') }}"
                        class="rounded-lg px-3.5 py-1.5 text-xs transition {{ request()->routeIs('doctor.plans') ? 'bg-white font-extrabold text-indigo-700 shadow-sm' : 'font-bold text-slate-600 hover:text-indigo-700' }}">
                        Subscriptions
                    </a>
                </nav>
            </div>

            <div class="flex items-center gap-2.5">
                <span id="doctorStatusBadge" class="hidden rounded-full px-2.5 py-1 text-[11px] font-extrabold uppercase"></span>
                <span id="doctorName" class="hidden text-sm font-bold text-slate-700 md:inline"></span>
                <button id="logoutBtn" type="button"
                    class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-600 transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-600">
                    Logout
                </button>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6">
        <div id="pendingBanner" class="hidden rounded-3xl border border-amber-200 bg-amber-50 p-4 text-xs font-bold text-amber-800">
            Your medical license is currently under Admin review. You can update your profile and monthly fee now; patients, care requests, appointments, and schedule unlock automatically once approved.
        </div>

        @yield('doctor-content')
    </main>
</div>

@yield('doctor-modals')

<script src="{{ asset('js/doctor/core.js') }}"></script>
@stack('scripts')
@endsection