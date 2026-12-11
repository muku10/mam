{{-- Select with options [value => label], old() repopulation and @error state. --}}
@props(['name', 'options' => [], 'value' => null, 'id' => null, 'placeholder' => null])
@php
    $id ??= $name;
    $selected = (string) old($name, $value);
    $hasError = $errors->has($name);
@endphp
<select
  name="{{ $name }}"
  id="{{ $id }}"
  @if ($hasError) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
  {{ $attributes->class([
      'block w-full rounded-lg border bg-white px-3 py-2.5 text-sm shadow-sm focus:outline-none focus:ring-2',
      'border-red-400 focus:ring-red-200' => $hasError,
      'border-slate-300 focus:border-navy focus:ring-navy/20' => ! $hasError,
  ]) }}
>
  @if ($placeholder)
    <option value="">{{ $placeholder }}</option>
  @endif
  @foreach ($options as $optionValue => $label)
    <option value="{{ $optionValue }}" @selected($selected === (string) $optionValue)>{{ $label }}</option>
  @endforeach
</select>
