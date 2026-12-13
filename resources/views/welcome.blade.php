@extends('layouts.app')

@section('title', 'Tawazun — Smart Pediatric Diabetes Care for Young Heroes')

@section('content')
<div class="relative overflow-hidden">
    <div class="pointer-events-none absolute -top-32 right-0 h-96 w-96 rounded-full bg-indigo-100/70 blur-3xl"></div>
    <div class="pointer-events-none absolute top-40 -left-24 h-80 w-80 rounded-full bg-cyan-100/60 blur-3xl"></div>

    <header class="relative z-10 border-b border-slate-100 bg-white/80 backdrop-blur-md">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-6 py-4">
            <a href="{{ route('landing') }}" class="focus:outline-none">
                <x-tawazun-logo size="md" />
            </a>

            <nav class="hidden items-center gap-8 text-sm font-semibold text-slate-600 md:flex">
                <a href="#roles" class="transition hover:text-indigo-600">Who It Serves</a>
                <a href="#features" class="transition hover:text-indigo-600">Features</a>
                <a href="#clinics" class="transition hover:text-indigo-600">For Clinics</a>
            </nav>

            <div class="flex items-center gap-3">
                <a href="{{ env('KIDS_APP_URL', 'http://localhost:5173') }}"
                   class="hidden items-center gap-2 rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-2.5 text-sm font-bold text-indigo-700 transition hover:bg-indigo-100 sm:inline-flex">
                    <svg class="h-4 w-4 text-amber-500" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M12 2L14.9 8.6L22 9.3L16.6 14L18.2 21L12 17.3L5.8 21L7.4 14L2 9.3L9.1 8.6L12 2Z" />
                    </svg>
                    Hero Mode
                </a>
                <a href="{{ route('portal') }}"
                   class="rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-bold text-white shadow-sm shadow-indigo-200 transition hover:bg-indigo-700">
                    Sign In
                </a>
            </div>
        </div>
    </header>

    <section class="relative z-10 mx-auto max-w-6xl px-6 pb-20 pt-16 lg:pt-24">
        <div class="grid items-center gap-12 lg:grid-cols-12">
            <div class="lg:col-span-7">
                <div class="inline-flex items-center gap-2 rounded-full border border-indigo-100 bg-indigo-50/80 px-4 py-1.5 text-xs font-bold text-indigo-700">
                    <span class="h-2 w-2 rounded-full bg-cyan-500"></span>
                    Pediatric Diabetes Care Meets Everyday Motivation
                </div>

                <h1 class="mt-6 text-4xl font-extrabold tracking-tight text-slate-900 sm:text-5xl lg:text-[3.4rem] lg:leading-[1.12]">
                    Smart diabetes care &amp; balance for
                    <span class="bg-gradient-to-r from-indigo-600 to-cyan-500 bg-clip-text text-transparent">young heroes.</span>
                </h1>

                <p class="mt-6 max-w-xl text-base leading-relaxed text-slate-600 sm:text-lg">
                    One connected platform uniting pediatric diabetes specialists, parents, and young heroes. Track glucose, scan meals with AI, book trusted doctors, and turn daily diabetes care into rewarding adventures.
                </p>

                <div class="mt-8 flex flex-wrap items-center gap-4">
                    <a href="{{ route('portal') }}"
                       class="inline-flex items-center gap-2 rounded-2xl bg-indigo-600 px-7 py-4 text-base font-bold text-white shadow-lg shadow-indigo-200 transition hover:-translate-y-0.5 hover:bg-indigo-700">
                        Choose Your Role
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M5 12h14" /><path d="m12 5 7 7-7 7" />
                        </svg>
                    </a>

                    <a href="{{ env('KIDS_APP_URL', 'http://localhost:5173') }}"
                       class="inline-flex items-center gap-2 rounded-2xl border-2 border-slate-200 bg-white px-6 py-4 text-base font-bold text-slate-700 transition hover:border-indigo-300 hover:bg-indigo-50/50 hover:text-indigo-700">
                        <svg class="h-5 w-5 text-amber-500" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M12 2L14.9 8.6L22 9.3L16.6 14L18.2 21L12 17.3L5.8 21L7.4 14L2 9.3L9.1 8.6L12 2Z" />
                        </svg>
                        Login as a Hero
                    </a>
                </div>

                <div class="mt-10 grid max-w-lg grid-cols-3 gap-6 border-t border-slate-100 pt-8">
                    <div>
                        <p class="text-2xl font-extrabold text-slate-900">AI Vision</p>
                        <p class="mt-0.5 text-xs font-medium text-slate-500">Instant meal &amp; carb estimates</p>
                    </div>
                    <div>
                        <p class="text-2xl font-extrabold text-slate-900">AR Active</p>
                        <p class="mt-0.5 text-xs font-medium text-slate-500">Private on-device movement</p>
                    </div>
                    <div>
                        <p class="text-2xl font-extrabold text-slate-900">Care Circle</p>
                        <p class="mt-0.5 text-xs font-medium text-slate-500">Doctor, Parent &amp; Young Hero</p>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-5">
                <div class="relative rounded-3xl border border-slate-200/80 bg-white p-6 shadow-2xl shadow-indigo-100/70">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                        <div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M22 12h-4l-3 9L9 3l-3 9H2" />
                                </svg>
                            </div>
                            <div>
                                <p class="text-sm font-bold text-slate-900">Daily Balance Snapshot</p>
                                <p class="text-xs text-slate-400">Real-time synced overview</p>
                            </div>
                        </div>
                        <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700">In Range</span>
                    </div>

                    <div class="mt-5 grid grid-cols-2 gap-4">
                        <div class="rounded-2xl bg-slate-50 p-4">
                            <p class="text-xs font-semibold text-slate-500">Blood Glucose</p>
                            <p class="mt-1 text-3xl font-extrabold text-indigo-600">112 <span class="text-xs font-semibold text-slate-400">mg/dL</span></p>
                            <p class="mt-1 text-[11px] font-semibold text-emerald-600">Optimal before lunch</p>
                        </div>

                        <div class="rounded-2xl bg-slate-50 p-4">
                            <p class="text-xs font-semibold text-slate-500">AI Meal Scan</p>
                            <p class="mt-1 text-3xl font-extrabold text-slate-900">42 <span class="text-xs font-semibold text-slate-400">g carbs</span></p>
                            <p class="mt-1 text-[11px] font-semibold text-cyan-600">Balanced glycemic load</p>
                        </div>
                    </div>

                    <div class="mt-4 rounded-2xl border border-indigo-100 bg-gradient-to-r from-indigo-50 to-cyan-50/70 p-4">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wide text-indigo-600">Hero Progress</p>
                                <p class="mt-0.5 text-sm font-bold text-slate-800">Level 4 &middot; 2 min AR Workout Done</p>
                            </div>
                            <span class="rounded-xl bg-white px-3 py-1.5 text-xs font-extrabold text-indigo-600 shadow-sm">+30 XP</span>
                        </div>
                        <div class="mt-3 h-2.5 w-full overflow-hidden rounded-full bg-white">
                            <div class="h-full w-3/4 rounded-full bg-gradient-to-r from-indigo-600 to-cyan-500"></div>
                        </div>
                    </div>

                    <div class="mt-4 flex items-center justify-between rounded-2xl bg-slate-900 px-4 py-3.5 text-white">
                        <div class="flex items-center gap-3">
                            <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-indigo-500/30 text-cyan-300">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="4" width="18" height="18" rx="2" /><line x1="16" y1="2" x2="16" y2="6" /><line x1="8" y1="2" x2="8" y2="6" /><line x1="3" y1="10" x2="21" y2="10" />
                                </svg>
                            </span>
                            <div>
                                <p class="text-xs font-bold">Doctor Pre-Visit AI Brief</p>
                                <p class="text-[11px] text-slate-300">14-day pediatric trend ready</p>
                            </div>
                        </div>
                        <span class="text-xs font-bold text-cyan-300">Synced</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section id="roles" class="border-y border-slate-100 bg-slate-50/70 py-20">
        <div class="mx-auto max-w-6xl px-6">
            <div class="mx-auto max-w-2xl text-center">
                <span class="text-xs font-extrabold uppercase tracking-widest text-indigo-600">Tailored Experiences</span>
                <h2 class="mt-2 text-3xl font-extrabold text-slate-900 sm:text-4xl">Designed for every person around your child</h2>
                <p class="mt-3 text-slate-600">Each role opens a focused space built specifically for pediatric diabetes care, without clutter.</p>
            </div>

            <div class="mt-12 grid gap-6 md:grid-cols-3">
                <div class="rounded-3xl border border-slate-200/80 bg-white p-7 shadow-sm transition hover:-translate-y-1 hover:shadow-md">
                    <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4.8 2.3A.3.3 0 1 0 5 2H4a2 2 0 0 0-2 2v5a6 6 0 0 0 6 6v0a6 6 0 0 0 6-6V4a2 2 0 0 0-2-2h-1a.2.2 0 1 0 .3.3" />
                            <path d="M8 15v1a6 6 0 0 0 6 6v0a6 6 0 0 0 6-6v-4" />
                            <circle cx="20" cy="10" r="2" />
                        </svg>
                    </div>
                    <h3 class="mt-5 text-xl font-bold text-slate-900">Pediatric Doctors &amp; Specialists</h3>
                    <p class="mt-2 text-sm leading-relaxed text-slate-600">
                        Review AI clinical briefs before visits, publish personalized diabetes care plans, manage schedules, and motivate young patients with bonus XP rewards.
                    </p>
                </div>

                <div class="rounded-3xl border border-slate-200/80 bg-white p-7 shadow-sm transition hover:-translate-y-1 hover:shadow-md">
                    <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-cyan-50 text-cyan-600">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" /><circle cx="9" cy="7" r="4" /><path d="M22 21v-2a4 4 0 0 0-3-3.87" /><path d="M16 3.13a4 4 0 0 1 0 7.75" />
                        </svg>
                    </div>
                    <h3 class="mt-5 text-xl font-bold text-slate-900">Parents &amp; Guardians</h3>
                    <p class="mt-2 text-sm leading-relaxed text-slate-600">
                        Monitor your child's glucose readings, meals, insulin doses, and weekly AI summaries in real time, manage hero login codes, and book visits via CliQ or cash.
                    </p>
                </div>

                <div class="rounded-3xl border border-slate-200/80 bg-white p-7 shadow-sm transition hover:-translate-y-1 hover:shadow-md">
                    <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-violet-50 text-violet-600">
                        <svg class="h-6 w-6 text-amber-500" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M12 2L14.9 8.6L22 9.3L16.6 14L18.2 21L12 17.3L5.8 21L7.4 14L2 9.3L9.1 8.6L12 2Z" />
                        </svg>
                    </div>
                    <h3 class="mt-5 text-xl font-bold text-slate-900">Young Heroes (Kids World)</h3>
                    <p class="mt-2 text-sm leading-relaxed text-slate-600">
                        Sign in with a simple Hero Code to design an AI RPG character, explore Tawazun House, earn XP for healthy habits, and play glucose-safe camera workouts.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <section id="features" class="py-20">
        <div class="mx-auto max-w-6xl px-6">
            <div class="grid gap-10 lg:grid-cols-2 lg:items-center">
                <div>
                    <span class="text-xs font-extrabold uppercase tracking-widest text-indigo-600">Built For Families</span>
                    <h2 class="mt-2 text-3xl font-extrabold text-slate-900">Clinical clarity without feeling cold</h2>
                    <p class="mt-4 text-slate-600 leading-relaxed">
                        Managing childhood diabetes is a daily journey. Tawazun pairs evidence-informed logging with thoughtful AI guidance and playful motivation so families stay calm and doctors stay informed.
                    </p>

                    <div class="mt-8 space-y-5">
                        <div class="flex gap-4">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-600 text-white font-bold">1</div>
                            <div>
                                <h4 class="font-bold text-slate-900">Snap or Type Any Meal</h4>
                                <p class="text-sm text-slate-600 mt-0.5">Instant calorie, carb, sugar, and glycemic estimates tailored to your child's diabetes profile.</p>
                            </div>
                        </div>

                        <div class="flex gap-4">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-600 text-white font-bold">2</div>
                            <div>
                                <h4 class="font-bold text-slate-900">Glucose-Safe Movement for Kids</h4>
                                <p class="text-sm text-slate-600 mt-0.5">On-device camera games check today's glucose range before starting and keep video 100% private.</p>
                            </div>
                        </div>

                        <div class="flex gap-4">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-600 text-white font-bold">3</div>
                            <div>
                                <h4 class="font-bold text-slate-900">Effortless Specialist Booking</h4>
                                <p class="text-sm text-slate-600 mt-0.5">Browse verified pediatric doctors, pick available slots, and confirm with CliQ or in-clinic cash.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div id="clinics" class="rounded-3xl bg-gradient-to-br from-indigo-600 via-indigo-700 to-violet-700 p-8 text-white shadow-xl shadow-indigo-200 sm:p-10">
                    <span class="inline-block rounded-full bg-white/15 px-3.5 py-1 text-xs font-bold tracking-wide">Ready To Begin?</span>
                    <h3 class="mt-4 text-2xl font-extrabold sm:text-3xl">Start your child's balanced journey in under a minute.</h3>
                    <p class="mt-3 text-sm leading-relaxed text-indigo-100 sm:text-base">
                        Whether you are a pediatric specialist opening a digital clinic or a parent setting up a safe, motivating world for your child with diabetes, Tawazun is built for you.
                    </p>

                    <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                        <a href="{{ route('portal') }}"
                           class="inline-flex items-center justify-center rounded-2xl bg-white px-6 py-3.5 text-sm font-extrabold text-indigo-700 transition hover:bg-indigo-50">
                            Enter Role Portal
                        </a>
                        <a href="{{ env('KIDS_APP_URL', 'http://localhost:5173') }}"
                           class="inline-flex items-center justify-center rounded-2xl border border-white/30 bg-white/10 px-6 py-3.5 text-sm font-bold text-white transition hover:bg-white/20">
                            Open Kids Hero World
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <footer class="border-t border-slate-100 bg-white py-8">
        <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-4 px-6 text-xs font-semibold text-indigo-600 sm:flex-row">
            <p class="text-slate-400">&copy; {{ date('Y') }} Tawazun Health Platform. All rights reserved.</p>
            <div class="flex flex-wrap items-center justify-center gap-4">
                <a href="#" class="hover:underline">Medical Privacy Standards</a>
                <span class="text-slate-300">|</span>
                <a href="#" class="hover:underline">Terms of Service</a>
                <span class="text-slate-300">|</span>
                <a href="#" class="hover:underline">Privacy Policy</a>
                <span class="text-slate-300">|</span>
                <a href="#" class="hover:underline">Clinic &amp; Family Guides</a>
            </div>
        </div>
    </footer>
</div>
@endsection