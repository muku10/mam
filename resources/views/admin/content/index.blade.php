@extends('layouts.admin')

@section('title', 'Site content')

@section('breadcrumb')
  <x-admin.breadcrumb :items="[['label' => 'Site content']]" />
@endsection

@section('content')
  <x-admin.page-header title="Site content" subtitle="Pick a page to edit its text, images and which sections are shown." />

  <x-ui.card>
    <ul class="-my-3 divide-y divide-slate-100">
      @foreach ($pages as $page)
        <li class="flex flex-wrap items-center justify-between gap-4 py-3">
          <div class="min-w-0">
            <a href="{{ route('admin.content.page', $page['key']) }}" class="font-medium text-slate-900 hover:text-navy hover:underline">{{ $page['label'] }}</a>
            <p class="mt-0.5 flex flex-wrap items-center gap-2 text-sm text-slate-500">
              {{ $page['count'] }} {{ \Illuminate\Support\Str::plural('section', $page['count']) }}
              @if ($page['edited'])<x-ui.badge variant="navy">{{ $page['edited'] }} edited</x-ui.badge>@endif
              @if ($page['hidden'])<x-ui.badge variant="warning">{{ $page['hidden'] }} hidden</x-ui.badge>@endif
              @if ($page['updated_at'])<span class="text-xs text-slate-400">Last changed {{ $page['updated_at']->diffForHumans() }}</span>@endif
            </p>
          </div>
          <div class="flex items-center gap-2">
            @if ($page['route'])
              <x-ui.button variant="secondary" size="sm" :href="route($page['route'])" target="_blank" rel="noopener">View ↗</x-ui.button>
            @endif
            <x-ui.button size="sm" :href="route('admin.content.page', $page['key'])">Open</x-ui.button>
          </div>
        </li>
      @endforeach
    </ul>
  </x-ui.card>
@endsection
