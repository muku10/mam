@extends('layouts.site')

@php
  $page = $site['leader_page'];
  $profile = $site['leader_profile'];
@endphp

@section('title', $page['title'].' | '.$site['name'])
@section('description', $page['meta_description'])
@section('canonical', route('leader'))

@section('content')
  <x-site.header :site="$site" />

  <x-site.page-hero
    :title="$page['title']"
    :image="$page['image']"
    :alt="$page['image_alt']"
    :crumbs="[['label' => 'Home', 'url' => route('home')], ['label' => $page['title']]]"
  />

  <main class="inner-content">
    <div class="feature-row">
      <figure class="leader-figure">
        <img class="leader-photo" src="{{ \App\Support\SiteImage::url($profile['image']) }}" alt="{{ $profile['image_alt'] }}" loading="lazy" />
        <figcaption class="caption">
          <strong>{{ $profile['name'] }}</strong>
          @if (filled($profile['dates'] ?? null))
            <span>{{ $profile['dates'] }}</span>
          @endif
        </figcaption>
      </figure>

      <article>
        <h2>{{ $profile['title'] }}</h2>
        @foreach ($profile['intro'] ?? [] as $paragraph)
          <p><x-ui.rich-text :text="$paragraph" /></p>
        @endforeach
        @if (filled($profile['quote'] ?? null))
          <x-site.quote-box :quote="$profile['quote']" />
        @endif
        @foreach ($profile['paragraphs'] as $paragraph)
          <p><x-ui.rich-text :text="$paragraph" /></p>
        @endforeach
        @if ($visible['leader_prayer'] ?? true)
          <x-site.icon-callout :title="$site['leader_prayer']['title']" :text="$site['leader_prayer']['text']" :icon="$site['leader_prayer']['icon']" />
        @endif
      </article>
    </div>
  </main>

  <x-site.footer :site="$site" :form-token="$formToken" />
@endsection
