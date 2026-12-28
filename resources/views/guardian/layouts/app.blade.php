@extends('layouts.app')

@section('content')
<div id="guardianApp"
    data-kids-url="{{ env('KIDS_APP_URL', 'http://localhost:5173') }}"
    data-doctors-url="{{ route('guardian.doctors') }}"
    data-plans-url="{{ route('guardian.plans') }}"
    data-dashboard-url="{{ route('guardian.dashboard') }}"
    class="min-h-screen bg-slate-50 text-slate-900">

    <header class="sticky top-0 z-30 border-b border-slate-200/80 bg-white/90 backdrop-blur-md">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-3.5 sm:px-6">
            <div class="flex items-center gap-4">
                <a href="{{ route('landing') }}"><x-tawazun-logo size="sm" /></a>


                <nav class="flex items-center gap-1 rounded-xl bg-slate-100 p-1">
                    <a href="{{ route('guardian.dashboard') }}"
                        class="rounded-lg px-3.5 py-1.5 text-xs transition {{ request()->routeIs('guardian.dashboard') ? 'bg-white font-extrabold text-indigo-700 shadow-sm' : 'font-bold text-slate-600 hover:text-indigo-700' }}">
                        My Children
                    </a>

                    <a id="navDoctorsLink" href="{{ route('guardian.doctors') }}"
                        class="inline-flex items-center gap-1.5 rounded-lg px-3.5 py-1.5 text-xs transition {{ request()->routeIs('guardian.doctors') ? 'bg-white font-extrabold text-indigo-700 shadow-sm' : 'font-bold text-slate-600 hover:text-indigo-700' }}">
                        <span id="navDoctorsLabel">Find Doctors</span>
                        <span id="navDoctorsBadge" class="hidden rounded-full bg-indigo-600 px-1.5 py-0.5 text-[10px] font-extrabold text-white"></span>
                    </a>

                    <a href="{{ route('guardian.plans') }}"
                        class="rounded-lg px-3.5 py-1.5 text-xs transition {{ request()->routeIs('guardian.plans') ? 'bg-white font-extrabold text-indigo-700 shadow-sm' : 'font-bold text-slate-600 hover:text-indigo-700' }}">
                        Subscriptions
                    </a>
                </nav>
            </div>

            <div class="flex items-center gap-2.5">
                <span id="guardianName" class="hidden text-sm font-bold text-slate-700 md:inline"></span>
                <a href="{{ env('KIDS_APP_URL', 'http://localhost:5173') }}" target="_blank"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-indigo-200 bg-indigo-50 px-3 py-2 text-xs font-extrabold text-indigo-700 transition hover:bg-indigo-100">
                    ★ Kids World
                </a>
                <button id="logoutBtn" type="button"
                    class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-600 transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-600">
                    Logout
                </button>
            </div>
        </div>
    </header>

    <div id="toastBox" class="fixed right-5 top-20 z-[60] hidden max-w-sm rounded-2xl border px-4 py-3 text-sm font-bold shadow-lg"></div>

    <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6">
        @yield('guardian-content')
    </main>
</div>

@yield('guardian-modals')

<script src="{{ asset('js/guardian/core.js') }}"></script>
@stack('scripts')
@endsection