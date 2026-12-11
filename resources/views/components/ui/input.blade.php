{{-- Text-like input with old() repopulation and @error state. Never repopulates passwords. --}}
@props(['name', 'type' => 'text', 'value' => null, 'id' => null])
@php
    $id ??= $name;
    $hasError = $errors->has($name);
    $current = $type === 'password' ? null : old($name, $value);
@endphp
<input
  type="{{ $type }}"
  name="{{ $name }}"
  id="{{ $id }}"
  @if ($current !== null) value="{{ $current }}" @endif
  @if ($hasError) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
  {{ $attributes->class([
      'block w-full rounded-lg border bg-white px-3 py-2.5 text-sm shadow-sm placeholder:text-slate-400 focus:outline-none focus:ring-2',
      'border-red-400 focus:ring-red-200' => $hasError,
      'border-slate-300 focus:border-navy focus:ring-navy/20' => ! $hasError,
  ]) }}
/>
