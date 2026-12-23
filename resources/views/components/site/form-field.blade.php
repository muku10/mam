{{--
  One labelled field of a public form (Resume, Online Registration), with its error message.
  prefix: id prefix, unique per form.
  field:  name, label, and optionally
          type (text | select | textarea | file | any input type), required (default true), wide,
          placeholder, max, auto (autocomplete), help, options + empty (select),
          accept + max_kb (file), attrs (extra input attributes: pattern, inputmode, min, data-*, …).
--}}
@props(['field', 'prefix'])
@php
    $name = $field['name'];
    $id = $prefix.'-'.$name;
    $type = $field['type'] ?? 'text';
    $required = $field['required'] ?? true;
    $help = $field['help'] ?? null;
    $placeholder = $field['placeholder'] ?? 'Enter '.$field['label'];
    $error = $errors->first($name);
    $aria = new \Illuminate\View\ComponentAttributeBag(array_filter([
        'aria-invalid' => $error ? 'true' : null,
        'aria-describedby' => trim(($help ? $id.'-help ' : '').($error ? $id.'-error' : '')),
    ]) + ($field['attrs'] ?? []));
@endphp
<div @class(['form-field', 'form-field-wide' => $field['wide'] ?? $type === 'textarea'])>
  <label for="{{ $id }}">{{ $field['label'] }}@if ($required) <b aria-hidden="true">*</b>@endif</label>
  @if ($type === 'select')
    <select id="{{ $id }}" name="{{ $name }}" @required($required) {{ $aria }}>
      <option value="">{{ $field['empty'] }}</option>
      @foreach ($field['options'] as $option)
        <option value="{{ $option }}" @selected(old($name) === $option)>{{ $option }}</option>
      @endforeach
    </select>
  @elseif ($type === 'textarea')
    <textarea id="{{ $id }}" name="{{ $name }}" @required($required) maxlength="{{ $field['max'] }}" placeholder="{{ $placeholder }}" {{ $aria }}>{{ old($name) }}</textarea>
  @elseif ($type === 'file')
    <input id="{{ $id }}" name="{{ $name }}" type="file" accept="{{ $field['accept'] }}" @required($required) data-max-bytes="{{ $field['max_kb'] * 1024 }}" data-max-message="Please choose a file of up to {{ $field['max_kb'] / 1024 }} MB." {{ $aria }} />
  @else
    <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" @required($required) value="{{ old($name) }}" autocomplete="{{ $field['auto'] ?? 'off' }}" @isset($field['max']) maxlength="{{ $field['max'] }}" @endisset @if ($type !== 'date') placeholder="{{ $placeholder }}" @endif {{ $aria }} />
  @endif
  @if ($help)<small id="{{ $id }}-help">{{ $help }}</small>@endif
  @if ($error)<span id="{{ $id }}-error" class="form-error">{{ $error }}</span>@endif
</div>
