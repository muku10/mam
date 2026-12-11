{{-- Label + control slot + hint + validation error. --}}
@props(['label' => null, 'for' => null, 'name' => null, 'hint' => null])
<div {{ $attributes->merge(['class' => 'space-y-1.5']) }}>
  @if ($label)
    <label @if ($for) for="{{ $for }}" @endif class="block text-sm font-medium text-slate-700">{{ $label }}</label>
  @endif
  {{ $slot }}
  @if ($hint)
    <p class="text-xs text-slate-500">{{ $hint }}</p>
  @endif
  @if ($name)
    @error($name)
      <p class="text-sm text-red-600" id="{{ $for ?? $name }}-error">{{ $message }}</p>
    @enderror
  @endif
</div>
