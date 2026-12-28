@extends('layouts.admin')

@section('title', $definition['label'])

@section('breadcrumb')
  <x-admin.breadcrumb :items="[['label' => 'Site content', 'url' => route('admin.content.index')], ['label' => $groupMeta['label'], 'url' => route('admin.content.page', $group)], ['label' => $definition['label']]]" />
@endsection

@php
    // After a failed save, show what the admin typed (lines/paragraphs come back as text).
    $formValues = $values;
    if (session()->hasOldInput('content')) {
        $old = old('content');
        $formValues = is_array($old) ? $old : $values;
        $restore = function (array $fields, mixed $data) use (&$restore): mixed {
            if (! is_array($data)) { return $data; }
            foreach ($fields as $name => $field) {
                if (! array_key_exists($name, $data)) { continue; }
                $data[$name] = match ($field['type']) {
                    'lines' => preg_split('/\R/', (string) $data[$name]) ?: [],
                    'paragraphs' => preg_split('/\R\s*\R/', (string) $data[$name]) ?: [],
                    'group' => $restore($field['fields'], $data[$name]),
                    'repeater' => is_array($data[$name]) ? array_map(fn ($row) => $restore($field['fields'], $row), $data[$name]) : [],
                    default => $data[$name],
                };
            }
            return $data;
        };
        $formValues = $restore($definition['fields'], $formValues);
    }

    // Columns of a table with uses_columns, for components/admin/cms-repeater-row.
    view()->share('cmsColumns', array_filter((array) ($formValues['columns'] ?? []), fn (mixed $column): bool => is_array($column) && isset($column['slot'])));
@endphp

@section('content')
  <x-admin.page-header :title="$definition['label']" :subtitle="$definition['description'] ?? null">
    <x-slot:actions>
      <x-ui.button variant="secondary" :href="route($groupMeta['route'] ?? 'home')" target="_blank" rel="noopener">View page ↗</x-ui.button>
    </x-slot:actions>
  </x-admin.page-header>

  @unless ($canUpdate)
    <x-ui.alert variant="info" class="mb-6">You have read-only access to site content.</x-ui.alert>
  @endunless

  <form method="POST" action="{{ route('admin.content.update', $key) }}" enctype="multipart/form-data" class="space-y-6" data-cms-form>
    @csrf
    @method('PUT')

    @if ($definition['toggleable'] ?? false)
      <x-ui.card>
        @if ($canUpdate)
          <x-ui.checkbox name="is_visible" label="Show this section on the homepage" :checked="$visible" />
        @else
          <p class="text-sm text-slate-700">This section is currently <strong>{{ $visible ? 'shown' : 'hidden' }}</strong> on the homepage.</p>
        @endif
      </x-ui.card>
    @endif

    <x-ui.card title="Content">
      <div class="grid gap-5 md:grid-cols-2">
        @foreach ($definition['fields'] as $fieldName => $field)
          <x-admin.cms-field :field="$field" :segments="[$fieldName]" :value="$formValues[$fieldName] ?? null" :disabled="! $canUpdate" />
        @endforeach
      </div>
    </x-ui.card>

    @if ($canUpdate)
      <div class="sticky bottom-0 -mx-4 flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 bg-white/95 px-4 py-3 backdrop-blur sm:-mx-6 sm:px-6 lg:-mx-8 lg:px-8">
        <p class="text-xs text-slate-500">
          @if ($stored?->content)
            Last saved {{ $stored->updated_at?->diffForHumans() }}@if ($stored->editor) by {{ $stored->editor->name }}@endif.
          @else
            Showing the original design content.
          @endif
        </p>
        <div class="flex gap-2">
          <x-ui.button variant="secondary" :href="route('admin.content.page', $group)">Cancel</x-ui.button>
          <x-ui.button>Save &amp; publish</x-ui.button>
        </div>
      </div>
    @endif
  </form>

  @if ($canUpdate && $stored?->content)
    <x-ui.card title="Reset" class="mt-6 max-w-xl">
      <p class="mb-3 text-sm text-slate-600">Discard all edits to this section and go back to the original design content. Uploaded images that are no longer used are deleted.</p>
      <form method="POST" action="{{ route('admin.content.destroy', $key) }}" data-confirm="Reset this section to the original content? Your edits will be lost.">
        @csrf
        @method('DELETE')
        <x-ui.button variant="danger" size="sm">Reset to default</x-ui.button>
      </form>
    </x-ui.card>
  @endif

  @if ($library)
    <x-admin.media-library :library="$library" />
  @endif
@endsection
