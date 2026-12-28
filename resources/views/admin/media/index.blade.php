@extends('layouts.admin')

@section('title', 'Media')

@section('breadcrumb')
  <x-admin.breadcrumb :items="[['label' => 'Media']]" />
@endsection

@section('content')
  <x-admin.page-header title="Media" subtitle="Every image the website can use and where it appears. Click a picture to open it full size." />

  <div class="mb-6 flex flex-wrap items-center gap-3">
    <label class="sr-only" for="media-page-filter">Search images</label>
    <input id="media-page-filter" type="search" placeholder="Search by file name…" autocomplete="off" data-media-page-filter
      class="w-64 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-navy focus:outline-none focus:ring-2 focus:ring-navy/20" />
    <p class="text-sm text-slate-500">{{ count($uploads) }} uploaded · {{ count($bundled) }} design images</p>
  </div>

  @php
    $sections = [
        ['title' => 'Uploaded photos', 'items' => $uploads, 'deletable' => $canDelete,
         'help' => 'Photos uploaded through Site content. Uploads that no page uses are deleted automatically.',
         'empty' => 'No uploaded photos yet. Upload one from any image field in Site content.'],
        ['title' => 'Design photos & icons', 'items' => $bundled, 'deletable' => false,
         'help' => 'Images that came with the website design. They are part of the site code, so they cannot be deleted here.',
         'empty' => 'No design images found.'],
    ];
  @endphp

  @foreach ($sections as $section)
    <x-ui.card :title="$section['title'].' ('.count($section['items']).')'" class="mb-6" data-media-page-group>
      <p class="mb-4 text-sm text-slate-500">{{ $section['help'] }}</p>
      @if ($section['items'] === [])
        <p class="text-sm text-slate-500">{{ $section['empty'] }}</p>
      @else
        <ul class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
          @foreach ($section['items'] as $item)
            <li class="flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white" data-media-tile data-media-name="{{ strtolower($item['name']) }}">
              <a href="{{ \App\Support\SiteImage::url($item['path']) }}" target="_blank" rel="noopener" class="block bg-slate-50" title="Open full size">
                <img src="{{ \App\Support\SiteImage::url($item['path']) }}" alt="" loading="lazy" @class(['h-40 w-full', 'object-cover' => ! $item['svg'], 'object-contain p-6' => $item['svg']]) />
              </a>
              <div class="flex flex-1 flex-col gap-2 p-3 text-sm">
                <p class="truncate font-medium text-slate-900" title="{{ $item['name'] }}">{{ $item['name'] }}</p>
                <p class="text-xs text-slate-500">
                  @if ($item['width']){{ $item['width'] }} × {{ $item['height'] }} px · @endif{{ \Illuminate\Support\Number::fileSize($item['size'], precision: 1) }}
                </p>
                <div class="flex-1">
                  @if ($item['used'] === [])
                    <x-ui.badge variant="warning">Not used</x-ui.badge>
                  @else
                    <p class="mb-1 text-xs font-medium uppercase tracking-wider text-slate-400">Used on</p>
                    <ul class="space-y-0.5">
                      @foreach (array_slice($item['used'], 0, 3) as $use)
                        <li><a href="{{ $use['url'] }}" class="text-xs text-navy underline-offset-2 hover:underline">{{ $use['label'] }}</a></li>
                      @endforeach
                    </ul>
                    @if (count($item['used']) > 3)
                      <details class="mt-0.5">
                        <summary class="cursor-pointer text-xs text-slate-500 hover:text-slate-800">+ {{ count($item['used']) - 3 }} more</summary>
                        <ul class="mt-0.5 space-y-0.5">
                          @foreach (array_slice($item['used'], 3) as $use)
                            <li><a href="{{ $use['url'] }}" class="text-xs text-navy underline-offset-2 hover:underline">{{ $use['label'] }}</a></li>
                          @endforeach
                        </ul>
                      </details>
                    @endif
                  @endif
                </div>
                @if ($section['deletable'])
                  @php
                    $confirm = $item['used'] === []
                        ? 'Delete '.$item['name'].'? This cannot be undone.'
                        : 'Delete '.$item['name'].'? It is used in '.count($item['used']).' place(s); the original design photo will be put back there. This cannot be undone.';
                  @endphp
                  <form method="POST" action="{{ route('admin.media.destroy', $item['name']) }}" data-confirm="{{ $confirm }}">
                    @csrf
                    @method('DELETE')
                    <x-ui.button variant="danger" size="sm" class="w-full justify-center">Delete</x-ui.button>
                  </form>
                @endif
              </div>
            </li>
          @endforeach
        </ul>
      @endif
    </x-ui.card>
  @endforeach
  <p class="hidden text-sm text-slate-500" data-media-page-empty>No images match your search.</p>
@endsection
