@extends('layouts.app')

@section('title', 'Sign In — Tawazun')

@section('content')
<div class="relative flex min-h-screen flex-col justify-between overflow-hidden bg-white">
    <div class="pointer-events-none absolute -top-24 left-1/2 h-80 w-[36rem] -translate-x-1/2 rounded-full bg-indigo-100/60 blur-3xl"></div>

    <header class="relative z-10 mx-auto flex w-full max-w-5xl items-center justify-between px-6 py-6">
        <a href="{{ route('landing') }}" class="inline-flex items-center gap-2 text-sm font-bold text-slate-500 transition hover:text-indigo-600">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <path d="m15 18-6-6 6-6" />
            </svg>
            Back to Home
        </a>

        <div class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-bold text-slate-600 shadow-sm">
            <svg class="h-4 w-4 text-cyan-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10" /><line x1="2" y1="12" x2="22" y2="12" /><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z" />
            </svg>
            <span>English</span>
        </div>
    </header>

    <main class="relative z-10 mx-auto flex w-full max-w-md flex-1 flex-col items-center justify-center px-6 py-8">
        <div class="mb-9 flex flex-col items-center text-center">
            <x-tawazun-logo size="lg" />
            <p class="mt-3 text-sm font-medium text-slate-500">
                Select how you would like to continue
            </p>
        </div>

        <div class="w-full space-y-3.5">
            <a href="{{ route('login', ['role' => 'doctor']) }}"
               class="group flex w-full items-center justify-between rounded-2xl bg-indigo-600 px-6 py-4 text-white shadow-md shadow-indigo-200/70 transition-all hover:-translate-y-0.5 hover:bg-indigo-700 hover:shadow-lg">
                <div class="flex items-center gap-4">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-white/15">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4.8 2.3A.3.3 0 1 0 5 2H4a2 2 0 0 0-2 2v5a6 6 0 0 0 6 6v0a6 6 0 0 0 6-6V4a2 2 0 0 0-2-2h-1a.2.2 0 1 0 .3.3" />
                            <path d="M8 15v1a6 6 0 0 0 6 6v0a6 6 0 0 0 6-6v-4" />
                            <circle cx="20" cy="10" r="2" />
                        </svg>
                    </span>
                    <div class="text-left">
                        <p class="text-base font-extrabold leading-tight">I am a Doctor / Specialist</p>
                        <p class="mt-0.5 text-xs font-medium text-indigo-100">Manage patients, schedules &amp; care plans</p>
                    </div>
                </div>
                <svg class="h-5 w-5 text-indigo-200 transition-transform group-hover:translate-x-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m9 18 6-6-6-6" />
                </svg>
            </a>

            <a href="{{ route('login', ['role' => 'patient']) }}"
               class="group flex w-full items-center justify-between rounded-2xl bg-indigo-600 px-6 py-4 text-white shadow-md shadow-indigo-200/70 transition-all hover:-translate-y-0.5 hover:bg-indigo-700 hover:shadow-lg">
                <div class="flex items-center gap-4">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-white/15">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 12h-4l-3 9L9 3l-3 9H2" />
                        </svg>
                    </span>
                    <div class="text-left">
                        <p class="text-base font-extrabold leading-tight">I am an Adult Patient</p>
                        <p class="mt-0.5 text-xs font-medium text-indigo-100">Track glucose, meals, insulin &amp; bookings</p>
                    </div>
                </div>
                <svg class="h-5 w-5 text-indigo-200 transition-transform group-hover:translate-x-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m9 18 6-6-6-6" />
                </svg>
            </a>

            <a href="{{ route('login', ['role' => 'guardian']) }}"
               class="group flex w-full items-center justify-between rounded-2xl bg-indigo-600 px-6 py-4 text-white shadow-md shadow-indigo-200/70 transition-all hover:-translate-y-0.5 hover:bg-indigo-700 hover:shadow-lg">
                <div class="flex items-center gap-4">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-white/15">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                            <circle cx="9" cy="7" r="4" />
                            <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                            <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                        </svg>
                    </span>
                    <div class="text-left">
                        <p class="text-base font-extrabold leading-tight">I am a Guardian / Caregiver</p>
                        <p class="mt-0.5 text-xs font-medium text-indigo-100">Monitor your child &amp; manage hero codes</p>
                    </div>
                </div>
                <svg class="h-5 w-5 text-indigo-200 transition-transform group-hover:translate-x-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m9 18 6-6-6-6" />
                </svg>
            </a>

            <a href="{{ env('KIDS_APP_URL', 'http://localhost:5173') }}"
               class="group flex w-full items-center justify-between rounded-2xl bg-gradient-to-r from-indigo-600 via-violet-600 to-cyan-500 px-6 py-4 text-white shadow-md shadow-cyan-100 transition-all hover:-translate-y-0.5 hover:shadow-lg">
                <div class="flex items-center gap-4">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-white/20">
                        <svg class="h-6 w-6 text-amber-300" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M12 2L14.9 8.6L22 9.3L16.6 14L18.2 21L12 17.3L5.8 21L7.4 14L2 9.3L9.1 8.6L12 2Z" />
                        </svg>
                    </span>
                    <div class="text-left">
                        <p class="text-base font-extrabold leading-tight">Login as a Hero</p>
                        <p class="mt-0.5 text-xs font-medium text-white/90">Kids World, voice guide &amp; active games</p>
                    </div>
                </div>
                <svg class="h-5 w-5 text-white/80 transition-transform group-hover:translate-x-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="m9 18 6-6-6-6" />
                </svg>
            </a>
        </div>

        <a href="{{ route('admin.login') }}"
           class="mt-7 text-sm font-bold text-indigo-600 transition hover:text-indigo-800 hover:underline">
            I am a Tawazun Admin
        </a>
    </main>

    <footer class="relative z-10 border-t border-slate-100 py-6">
        <div class="mx-auto flex max-w-4xl flex-wrap items-center justify-center gap-x-4 gap-y-2 px-6 text-xs font-semibold text-indigo-600">
            <a href="#" class="hover:underline">HIPAA &amp; Medical Privacy Notice</a>
            <span class="text-slate-300">|</span>
            <a href="#" class="hover:underline">Terms of Service</a>
            <span class="text-slate-300">|</span>
            <a href="#" class="hover:underline">Privacy Policy</a>
            <span class="text-slate-300">|</span>
            <a href="#" class="hover:underline">Clinic &amp; Family User Guides</a>
        </div>
    </footer>
</div>
@endsection