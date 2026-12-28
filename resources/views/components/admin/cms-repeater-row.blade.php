{{--
  One row of a CMS repeater (see cms-field). Options in config/cms.php:
  compact:     text fields side by side on one line, for long lists. With uses_columns
               there is one box per column the admin chose; app.js keeps them in step.
  collapsible: only the row's first field and count show until it is opened.
--}}
@props(['field', 'segments', 'row' => [], 'depth' => 0, 'itemLabel' => 'Item', 'disabled' => false])
@php $row = is_array($row) ? $row : []; @endphp

@if ($field['compact'] ?? false)
  @php
      $usesColumns = $field['uses_columns'] ?? false;
      // name => label: the fields of the row, or the columns the admin chose.
      $cells = $usesColumns
          ? array_map(fn (mixed $label): string => (string) $label, array_column($cmsColumns ?? [], 'label', 'slot'))
          : array_map(fn (array $child): string => $child['label'], array_filter($field['fields'], fn (array $child): bool => $child['type'] !== 'slot'));
      $prefix = 'content['.implode('][', $segments).']';
  @endphp
  <div class="py-1" data-repeater-item @if ($usesColumns) data-cells="{{ $prefix }}" @endif>
    <div class="flex flex-wrap items-center gap-2 sm:flex-nowrap">
      <span class="w-6 shrink-0 text-right text-xs text-slate-500" data-repeater-number></span>
      @foreach ($field['fields'] as $childName => $child)
        @if ($child['type'] === 'slot')<input type="hidden" name="{{ $prefix }}[{{ $childName }}]" value="{{ $row[$childName] ?? '' }}" data-column-slot data-slots="{{ implode(',', $child['options']) }}" />@endif
      @endforeach
      @foreach ($cells as $childName => $label)
        @php
            $child = $field['fields'][$childName] ?? [];
            $hasError = $errors->has('content.'.implode('.', [...$segments, $childName]));
        @endphp
        <input type="text" name="{{ $prefix }}[{{ $childName }}]" value="{{ is_scalar($row[$childName] ?? null) ? $row[$childName] : '' }}" maxlength="{{ $child['max'] ?? 255 }}"
          aria-label="{{ $label }}" placeholder="{{ $label }}" @required($child['required'] ?? true) @disabled($disabled) data-repeater-cell @if ($usesColumns) data-slot="{{ $childName }}" @endif
          @class(['block w-full min-w-0 flex-1 basis-40 rounded-md border bg-white px-2.5 py-1.5 text-sm focus:outline-none focus:ring-2 disabled:bg-slate-50 sm:basis-0', 'border-red-400 focus:ring-red-200' => $hasError, 'border-slate-300 focus:border-navy focus:ring-navy/20' => ! $hasError]) />
      @endforeach
      @unless ($disabled)
        <div class="flex shrink-0 items-center">
          <x-ui.button type="button" variant="ghost" size="sm" data-repeater-up aria-label="Move up">↑</x-ui.button>
          <x-ui.button type="button" variant="ghost" size="sm" data-repeater-down aria-label="Move down">↓</x-ui.button>
          <x-ui.button type="button" variant="ghost" size="sm" data-repeater-remove aria-label="Remove {{ strtolower($itemLabel) }}" class="text-red-600 hover:bg-red-50">×</x-ui.button>
        </div>
      @endunless
    </div>
    @foreach ($field['fields'] as $childName => $child)
      @error('content.'.implode('.', [...$segments, $childName]))<p class="mt-1 pl-8 text-sm text-red-600">{{ $message }}</p>@enderror
    @endforeach
  </div>
@else
  @php
      $collapsible = $field['collapsible'] ?? false;
      // A new row, and one with an error inside, start open.
      $isOpen = ! $collapsible || $row === [] || $errors->has('content.'.implode('.', $segments).'.*');
      $first = $row[array_key_first($field['fields'])] ?? '';
  @endphp
  <div class="rounded-lg border border-slate-200 bg-slate-50/60 p-4" data-repeater-item>
    <div class="flex items-center justify-between gap-2">
      @if ($collapsible)
        <button type="button" class="flex min-w-0 flex-1 items-center gap-2 text-left text-sm" data-repeater-toggle aria-expanded="{{ $isOpen ? 'true' : 'false' }}">
          <span aria-hidden="true" class="cms-row-chevron text-slate-500">›</span>
          <span class="shrink-0 text-slate-500"><span data-repeater-number></span>.</span>
          <strong class="truncate font-semibold text-slate-900" data-repeater-title>{{ is_scalar($first) ? $first : '' }}</strong>
          <span class="shrink-0 text-xs text-slate-500" data-repeater-count></span>
        </button>
      @else
        <p class="text-sm font-medium text-slate-700">{{ $itemLabel }} <span data-repeater-number></span></p>
      @endif
      @unless ($disabled)
        <div class="flex items-center gap-1">
          <x-ui.button type="button" variant="ghost" size="sm" data-repeater-up aria-label="Move up">↑</x-ui.button>
          <x-ui.button type="button" variant="ghost" size="sm" data-repeater-down aria-label="Move down">↓</x-ui.button>
          <x-ui.button type="button" variant="ghost" size="sm" data-repeater-remove class="text-red-600 hover:bg-red-50">Remove</x-ui.button>
        </div>
      @endunless
    </div>
    <div data-repeater-body @if (! $isOpen) hidden @endif>
      <div class="mt-3 grid gap-4 md:grid-cols-2">
        @foreach ($field['fields'] as $childName => $child)
          <x-admin.cms-field :field="$child" :segments="[...$segments, $childName]" :value="$row[$childName] ?? null" :depth="$depth + 1" :disabled="$disabled" />
        @endforeach
      </div>
    </div>
  </div>
@endif
