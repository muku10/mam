@props(['variant' => 'neutral'])
@php
    $classes = match ($variant) {
        'success' => 'bg-emerald-100 text-emerald-800',
        'warning' => 'bg-amber-100 text-amber-800',
        'danger' => 'bg-red-100 text-red-700',
        'gold' => 'bg-cream text-[#9b7628]',
        'navy' => 'bg-navy/10 text-navy',
        default => 'bg-slate-100 text-slate-700',
    };
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium '.$classes]) }}>{{ $slot }}</span>
