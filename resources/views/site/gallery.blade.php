@extends('layouts.site')

@php
    $page = $site['gallery_page'];
    $intro = $site['gallery_intro'];
    $filters = collect([['slug' => '', 'name' => 'All photos', 'count' => $categories->sum(fn ($category): int => $category->photos->count())]])
        ->concat($categories->map(fn ($category): array => ['slug' => $category->slug, 'name' => $category->name, 'count' => $category->photos->count()]));
@endphp

@section('title', $page['title'].' | '.$site['name'])
@section('description', $page['meta_description'])
@section('canonical', route('gallery'))

@section('content')
  <x-site.header :site="$site" />

  <x-site.page-hero
    :title="$page['title']"
    :image="$page['image']"
    :alt="$page['image_alt']"
    :crumbs="[['label' => 'Home', 'url' => route('home')], ['label' => $page['title']]]"
  />

  <main class="gallery-page container-page">
    @if ($visible['gallery_intro'] ?? true)
      <div class="gallery-intro">
        <x-ui.section-heading :eyebrow="$intro['eyebrow']" :title="$intro['title']" :subtitle="$intro['text']" title-class="text-navy" subtitle-class="mt-4 max-w-3xl text-navy/60" />
      </div>
    @endif

    @if ($categories->isEmpty())
      <p class="gallery-empty">Photos will be added here soon.</p>
    @else
      <div data-gallery>
        {{-- Plain links: they also work without JavaScript and can be shared. --}}
        <nav class="gallery-filters" aria-label="Filter photos by category">
          @foreach ($filters as $filter)
            <a
              href="{{ route('gallery', $filter['slug'] !== '' ? ['category' => $filter['slug']] : []) }}"
              class="gallery-filter"
              data-gallery-filter="{{ $filter['slug'] }}"
              @if ($filter['slug'] === ($current?->slug ?? '')) aria-current="true" @endif
            >{{ $filter['name'] }} <span class="gallery-filter-count">{{ $filter['count'] }}</span></a>
          @endforeach
        </nav>
        <p class="sr-only" role="status" data-gallery-status></p>

        @foreach ($categories as $category)
          <section class="gallery-section" aria-labelledby="gallery-{{ $category->slug }}" data-gallery-section="{{ $category->slug }}" @if ($current !== null && ! $category->is($current)) hidden @endif>
            <h3 class="gallery-heading" id="gallery-{{ $category->slug }}">{{ $category->name }}</h3>
            <ul class="gallery-grid">
              @foreach ($category->photos as $photo)
                <x-site.gallery-tile :photo="$photo" />
              @endforeach
            </ul>
          </section>
        @endforeach

        <div class="gallery-more" data-gallery-more hidden>
          <x-ui.button variant="gold" type="button">Show more photos</x-ui.button>
        </div>
      </div>

      <x-site.gallery-lightbox />
    @endif
  </main>

  <x-site.footer :site="$site" :form-token="$formToken" />
@endsection
