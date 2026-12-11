{{--
  Button / link button.
  variant: gold (public site) | primary | secondary | danger | ghost (admin)
  size:    md | sm   (admin variants only; the site "gold" style is fixed by the design)
  href:    renders an <a> when set, otherwise a <button>.
--}}
@props(['variant' => 'primary', 'size' => 'md', 'href' => null, 'type' => 'submit', 'icon' => null])
@php
    $base = match ($variant) {
        'gold' => 'gold-button',
        default => 'inline-flex items-center justify-center gap-2 rounded-lg font-medium transition focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-60 '
            .($size === 'sm' ? 'px-3 py-1.5 text-xs' : 'px-4 py-2.5 text-sm').' '
            .match ($variant) {
                'secondary' => 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50',
                'danger' => 'bg-red-600 text-white hover:bg-red-700',
                'ghost' => 'text-slate-600 hover:bg-slate-100',
                default => 'bg-navy text-white hover:bg-deep',
            },
    };
@endphp
@if ($href)
  <a href="{{ $href }}" {{ $attributes->merge(['class' => $base]) }}>@if ($icon)<span aria-hidden="true">{{ $icon }}</span>@endif{{ $slot }}</a>
@else
  <button type="{{ $type }}" {{ $attributes->merge(['class' => $base]) }}>@if ($icon)<span aria-hidden="true">{{ $icon }}</span>@endif{{ $slot }}</button>
@endif
