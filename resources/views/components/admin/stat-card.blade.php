@props(['title', 'value', 'subtitle' => null, 'icon' => null])
<div {{ $attributes->merge(['class' => 'rounded-xl border border-slate-200 bg-white p-5 shadow-sm']) }}>
  <div class="flex items-start justify-between">
    <p class="text-sm text-slate-500">{{ $title }}</p>
    @if ($icon)<span aria-hidden="true" class="text-gold">{{ $icon }}</span>@endif
  </div>
  <p class="mt-2 text-3xl font-semibold text-navy">{{ $value }}</p>
  @if ($subtitle)<p class="mt-1 text-xs text-slate-400">{{ $subtitle }}</p>@endif
</div>
