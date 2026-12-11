{{-- Checkbox that always submits a value (hidden 0 + checkbox 1). --}}
@props(['name', 'label', 'checked' => false, 'id' => null])
@php
    $id ??= $name;
    $isChecked = (bool) old($name, $checked);
@endphp
<div {{ $attributes->merge(['class' => 'flex items-center gap-2']) }}>
  <input type="hidden" name="{{ $name }}" value="0" />
  <input type="checkbox" name="{{ $name }}" id="{{ $id }}" value="1" @checked($isChecked) class="size-4 rounded border-slate-300 text-navy focus:ring-navy/30" />
  <label for="{{ $id }}" class="text-sm text-slate-700">{{ $label }}</label>
</div>
@error($name)
  <p class="text-sm text-red-600">{{ $message }}</p>
@enderror
