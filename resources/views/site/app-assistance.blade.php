@extends('layouts.site')

@php
  $page = $site['app_assistance_page'];
  $guide = $site['app_assistance_guide'];
@endphp

@section('title', $page['title'].' | '.$site['name'])
@section('description', $page['meta_description'])
@section('canonical', route('app-assistance'))

@section('content')
  <x-site.header :site="$site" />

  <x-site.page-hero
    :title="$page['title']"
    :image="$page['image']"
    :alt="$page['image_alt']"
    :crumbs="[['label' => 'Home', 'url' => route('home')], ['label' => $page['title']]]"
    short
  />

  <main class="doc-page doc-page-split">
    <article class="doc-copy">
      <h2>{{ $guide['title'] }}</h2>
      @if ($guide['subtitle'] !== '')
        <h3>{{ $guide['subtitle'] }}</h3>
      @endif
      <ol>
        @foreach ($guide['steps'] as $step)<li>{!! \App\Support\RichText::inline($step) !!}</li>@endforeach
      </ol>
      @foreach ($guide['notes'] as $note)
        <p>{!! \App\Support\RichText::inline($note) !!}</p>
      @endforeach
    </article>
    <x-site.app-preview />
  </main>

  <x-site.footer :site="$site" :form-token="$formToken" />
@endsection
