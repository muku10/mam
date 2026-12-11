@extends('layouts.admin')

@section('title', $meta['label'].' · Site content')

@section('breadcrumb')
  <x-admin.breadcrumb :items="[['label' => 'Site content', 'url' => route('admin.content.index')], ['label' => $meta['label']]]" />
@endsection

@section('content')
  <x-admin.page-header :title="$meta['label']" :subtitle="$group === 'page' ? 'Sections in the order they appear on the homepage.' : ($meta['route'] ? 'Sections in the order they appear on the page.' : 'Shown on every page: top bar, menu, contact details, social links, footer and SEO.')">
    @if ($meta['route'])
      <x-slot:actions>
        <x-ui.button variant="secondary" :href="route($meta['route'])" target="_blank" rel="noopener">View page ↗</x-ui.button>
      </x-slot:actions>
    @endif
  </x-admin.page-header>

  @php $canUpdate = auth('admin')->user()?->can('update', \App\Models\SiteSection::class); @endphp

  <x-ui.card>
    <ul class="-my-3 divide-y divide-slate-100">
      @foreach ($sections as $section)
        <li class="flex flex-wrap items-center justify-between gap-4 py-3">
          <div class="min-w-0">
            <p class="flex flex-wrap items-center gap-2 font-medium text-slate-900">
              {{ $section['label'] }}
              @if ($section['toggleable'])
                <x-ui.badge :variant="$section['visible'] ? 'success' : 'warning'">{{ $section['visible'] ? 'Shown' : 'Hidden' }}</x-ui.badge>
              @endif
              @if ($section['customised'])
                <x-ui.badge variant="navy">Edited</x-ui.badge>
              @endif
            </p>
            <p class="text-sm text-slate-500">{{ $section['description'] }}</p>
            @if ($section['updated_at'])
              <p class="text-xs text-slate-400">Last changed {{ $section['updated_at']->diffForHumans() }}@if ($section['editor']) by {{ $section['editor'] }}@endif</p>
            @endif
          </div>
          <div class="flex items-center gap-2">
            @if ($section['toggleable'] && $canUpdate)
              <form method="POST" action="{{ route('admin.content.visibility', $section['key']) }}">
                @csrf
                @method('PATCH')
                <input type="hidden" name="visible" value="{{ $section['visible'] ? 0 : 1 }}" />
                <x-ui.button variant="secondary" size="sm">{{ $section['visible'] ? 'Hide' : 'Show' }}</x-ui.button>
              </form>
            @endif
            <x-ui.button size="sm" :href="route('admin.content.edit', $section['key'])">{{ $canUpdate ? 'Edit' : 'View' }}</x-ui.button>
          </div>
        </li>
      @endforeach
    </ul>
  </x-ui.card>
@endsection
