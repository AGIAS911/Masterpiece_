@props(['size' => 'md', 'showText' => true])

@php
    $uid = uniqid('twz_');
    $iconSizes = [
        'sm' => 'h-9 w-9',
        'md' => 'h-11 w-11',
        'lg' => 'h-16 w-16',
    ];
    $textSizes = [
        'sm' => 'text-xl',
        'md' => 'text-2xl',
        'lg' => 'text-4xl',
    ];
    $iconClass = $iconSizes[$size] ?? $iconSizes['md'];
    $textClass = $textSizes[$size] ?? $textSizes['md'];
@endphp

<div {{ $attributes->merge(['class' => 'inline-flex items-center gap-3 select-none']) }}>
    <svg class="{{ $iconClass }} shrink-0" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <defs>
            <linearGradient id="{{ $uid }}_stroke" x1="8" y1="12" x2="40" y2="36" gradientUnits="userSpaceOnUse">
                <stop offset="0%" stop-color="#4F46E5" />
                <stop offset="65%" stop-color="#6366F1" />
                <stop offset="100%" stop-color="#06B6D4" />
            </linearGradient>
            <linearGradient id="{{ $uid }}_tint" x1="8" y1="12" x2="40" y2="36" gradientUnits="userSpaceOnUse">
                <stop offset="0%" stop-color="#4F46E5" stop-opacity="0.09" />
                <stop offset="100%" stop-color="#06B6D4" stop-opacity="0.09" />
            </linearGradient>
        </defs>

        <polygon points="16,12 32,12 40,24 32,36 16,36 8,24" fill="url(#{{ $uid }}_tint)" />

        <path d="M23.5 12H16L8 24L16 36H32L40 24L37.2 19.8" stroke="url(#{{ $uid }}_stroke)" stroke-width="3.6" stroke-linecap="round" stroke-linejoin="round" />

        <path d="M16 12V5.5" stroke="#4F46E5" stroke-width="3.6" stroke-linecap="round" />
        <path d="M32 36V42.5" stroke="#06B6D4" stroke-width="3.6" stroke-linecap="round" />

        <circle cx="32.5" cy="12" r="3.8" stroke="#06B6D4" stroke-width="3.2" />
    </svg>

    @if($showText)
        <div class="flex flex-col leading-none">
            <span class="{{ $textClass }} font-extrabold tracking-tight text-indigo-600">Tawazun</span>
            @if($size === 'lg')
                <span class="mt-1 text-[11px] font-bold tracking-[0.18em] uppercase text-slate-400">C6H12O6 Balance</span>
            @endif
        </div>
    @endif
</div>