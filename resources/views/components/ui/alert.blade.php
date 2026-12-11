@props(['variant' => 'info', 'title' => null])
@php
    $classes = match ($variant) {
        'success' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
        'warning' => 'border-amber-200 bg-amber-50 text-amber-900',
        'danger' => 'border-red-200 bg-red-50 text-red-800',
        default => 'border-sky-200 bg-sky-50 text-sky-900',
    };
@endphp
<div role="{{ $variant === 'danger' ? 'alert' : 'status' }}" {{ $attributes->merge(['class' => 'rounded-lg border px-4 py-3 text-sm '.$classes]) }}>
  @if ($title)
    <p class="font-semibold">{{ $title }}</p>
  @endif
  {{ $slot }}
</div>
