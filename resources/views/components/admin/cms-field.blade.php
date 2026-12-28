{{--
  One CMS form field, rendered from its config/cms.php definition.
  Recursive: groups and repeaters render their child fields with this component.

  segments: path inside the section, e.g. ['items', 0, 'title']. Repeater rows
  inside a <template> use the placeholder "__INDEX_{depth}__", which the admin
  JS replaces with a unique number when a row is added.
  Inputs are named content[...] ; uploads files[...] ; errors use dot keys.
--}}
@props(['field', 'segments', 'value' => null, 'depth' => 0, 'disabled' => false])
@php
    $type = $field['type'];
    $label = $field['label'] ?? end($segments);
    $required = $field['required'] ?? true;
    $bracket = '['.implode('][', $segments).']';
    $dot = implode('.', $segments);
    $name = 'content'.$bracket;
    $id = 'cms-'.str_replace(['.', '_'], '-', $dot);
    $error = $errors->first('content.'.$dot) ?: $errors->first('files.'.$dot);
    $inputClass = 'block w-full rounded-lg border bg-white px-3 py-2.5 text-sm shadow-sm focus:outline-none focus:ring-2 disabled:bg-slate-50 '
        .($error ? 'border-red-400 focus:ring-red-200' : 'border-slate-300 focus:border-navy focus:ring-navy/20');
    $text = match ($type) {
        'lines' => implode("\n", is_array($value) ? $value : []),
        'paragraphs' => implode("\n\n", is_array($value) ? $value : []),
        default => is_scalar($value) ? (string) $value : '',
    };
@endphp

@if ($type === 'group')
  <fieldset class="space-y-4 rounded-lg border border-slate-200 p-4 md:col-span-2">
    <legend class="px-1 text-sm font-semibold text-slate-800">{{ $label }}</legend>
    <div class="grid gap-4 md:grid-cols-2">
      @foreach ($field['fields'] as $childName => $child)
        <x-admin.cms-field :field="$child" :segments="[...$segments, $childName]" :value="is_array($value) ? ($value[$childName] ?? null) : null" :depth="$depth" :disabled="$disabled" />
      @endforeach
    </div>
  </fieldset>

@elseif ($type === 'repeater')
  @php
      $rows = is_array($value) ? $value : [];
      $placeholder = '__INDEX_'.$depth.'__';
      $itemLabel = $field['item_label'] ?? 'Item';
      $max = (int) ($field['max'] ?? 50);
      $min = (int) ($field['min'] ?? 0);
  @endphp
  <fieldset class="space-y-3 md:col-span-2" data-repeater data-placeholder="{{ $placeholder }}" data-max="{{ $max }}" data-min="{{ $min }}" @if ($field['defines_columns'] ?? false) data-columns @endif>
    <legend class="text-sm font-semibold text-slate-800">{{ $label }} <span class="font-normal text-slate-500">(up to {{ $max }})</span></legend>
    @if ($error)<p class="text-sm text-red-600">{{ $error }}</p>@endif
    @if (isset($field['help']))<p class="text-xs text-slate-500">{{ $field['help'] }}</p>@endif

    <div class="space-y-3" data-repeater-items>
      @foreach ($rows as $rowKey => $row)
        <x-admin.cms-repeater-row :field="$field" :segments="[...$segments, $rowKey]" :row="$row" :depth="$depth" :item-label="$itemLabel" :disabled="$disabled" />
      @endforeach
    </div>

    @unless ($disabled)
      <template data-repeater-template>
        <x-admin.cms-repeater-row :field="$field" :segments="[...$segments, $placeholder]" :row="[]" :depth="$depth" :item-label="$itemLabel" />
      </template>
      <x-ui.button type="button" variant="secondary" size="sm" data-repeater-add icon="+">Add {{ strtolower($itemLabel) }}</x-ui.button>
    @endunless
  </fieldset>

@elseif ($type === 'image')
  <div class="space-y-1.5 md:col-span-2" data-image-field>
    <label for="{{ $id }}" class="block text-sm font-medium text-slate-700">{{ $label }}</label>
    <div class="flex flex-wrap items-start gap-4">
      @if ($text !== '')
        <img src="{{ \App\Support\SiteImage::url($text) }}" alt="" class="h-24 w-36 rounded-lg border border-slate-200 bg-slate-50 object-cover" data-image-preview />
      @else
        <div class="flex h-24 w-36 items-center justify-center rounded-lg border border-dashed border-slate-300 text-xs text-slate-400" data-image-preview>No image</div>
      @endif
      <div class="min-w-0 flex-1 space-y-1.5">
        <input type="hidden" name="{{ $name }}" value="{{ $text }}" data-image-value />
        <input type="file" name="files{{ $bracket }}" id="{{ $id }}" accept="image/jpeg,image/png,image/webp" @disabled($disabled)
          class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-navy file:px-3 file:py-2 file:text-sm file:font-medium file:text-white hover:file:bg-deep" data-image-input />
        @unless ($disabled)
          <div class="flex flex-wrap items-center gap-2">
            <x-ui.button type="button" variant="secondary" size="sm" data-media-open>Choose from library</x-ui.button>
            <span class="text-xs text-slate-400">or upload a new one above</span>
            <span class="hidden text-xs font-medium text-emerald-700" data-media-chosen></span>
          </div>
        @endunless
        <p class="text-xs text-slate-500">{{ $field['help'] ?? '' }} JPG, PNG or WebP, up to {{ (int) round(config('cms.uploads.max_kilobytes') / 1024) }} MB. {{ $text !== '' ? 'Leave both empty to keep the current image.' : '' }}</p>
      </div>
    </div>
    @if ($error)<p class="text-sm text-red-600">{{ $error }}</p>@endif
  </div>

@else
  @php $wide = in_array($type, ['textarea', 'lines', 'paragraphs'], true); @endphp
  <div @class(['space-y-1.5', 'md:col-span-2' => $wide])>
    <label for="{{ $id }}" class="block text-sm font-medium text-slate-700">{{ $label }}@unless ($required)<span class="font-normal text-slate-400"> (optional)</span>@endunless</label>
    @if ($wide)
      <textarea name="{{ $name }}" id="{{ $id }}" rows="{{ $field['rows'] ?? ($type === 'lines' ? 2 : 3) }}" @if ($required) required @endif @disabled($disabled) @if (isset($field['max'])) maxlength="{{ $field['max'] }}" @endif class="{{ $inputClass }}">{{ $text }}</textarea>
    @elseif ($type === 'select')
      <select name="{{ $name }}" id="{{ $id }}" @disabled($disabled) class="{{ $inputClass }}">
        @foreach ($field['options'] as $optionValue => $optionLabel)
          <option value="{{ $optionValue }}" @selected($text === (string) $optionValue)>{{ $optionLabel }}</option>
        @endforeach
      </select>
    @else
      <input type="{{ $type === 'email' ? 'email' : 'text' }}" name="{{ $name }}" id="{{ $id }}" value="{{ $text }}" @if ($required) required @endif @disabled($disabled)
        maxlength="{{ $type === 'url' ? 2048 : ($field['max'] ?? 255) }}" @if ($type === 'url') placeholder="#, /page or https://…" spellcheck="false" @endif class="{{ $inputClass }}" />
    @endif
    @if (isset($field['help']) || $type === 'lines')
      <p class="text-xs text-slate-500">{{ $field['help'] ?? 'One line per row.' }}</p>
    @endif
    @if ($error)<p class="text-sm text-red-600">{{ $error }}</p>@endif
  </div>
@endif
