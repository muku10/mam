{{-- One row of a CMS repeater (see cms-field). --}}
@props(['field', 'segments', 'row' => [], 'depth' => 0, 'itemLabel' => 'Item', 'disabled' => false])
<div class="rounded-lg border border-slate-200 bg-slate-50/60 p-4" data-repeater-item>
  <div class="mb-3 flex items-center justify-between gap-2">
    <p class="text-sm font-medium text-slate-700">{{ $itemLabel }} <span data-repeater-number></span></p>
    @unless ($disabled)
      <div class="flex items-center gap-1">
        <x-ui.button type="button" variant="ghost" size="sm" data-repeater-up aria-label="Move up">↑</x-ui.button>
        <x-ui.button type="button" variant="ghost" size="sm" data-repeater-down aria-label="Move down">↓</x-ui.button>
        <x-ui.button type="button" variant="ghost" size="sm" data-repeater-remove class="text-red-600 hover:bg-red-50">Remove</x-ui.button>
      </div>
    @endunless
  </div>
  <div class="grid gap-4 md:grid-cols-2">
    @foreach ($field['fields'] as $childName => $child)
      <x-admin.cms-field :field="$child" :segments="[...$segments, $childName]" :value="is_array($row) ? ($row[$childName] ?? null) : null" :depth="$depth + 1" :disabled="$disabled" />
    @endforeach
  </div>
</div>
