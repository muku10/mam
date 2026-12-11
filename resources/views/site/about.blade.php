@extends('layouts.site')

@php $page = $site['about_page']; @endphp

@section('title', $page['title'].' | '.$site['name'])
@section('description', $page['meta_description'])
@section('canonical', route('about'))

@section('content')
  <x-site.header :site="$site" />

  <x-site.page-hero
    :title="$page['title']"
    :image="$page['image']"
    :alt="$page['image_alt']"
    :crumbs="[['label' => 'Home', 'url' => route('home')], ['label' => $page['title']]]"
  />

  <main class="inner-content">
    @if ($visible['about_history'] ?? true)
      <x-site.about-history :history="$site['about_history']" />
    @endif
    @if ($visible['about_education'] ?? true)
      <x-site.feature-card :title="$site['about_education']['title']" :paragraphs="$site['about_education']['paragraphs']" :icon="$site['about_education']['icon']" />
    @endif
  </main>

  <x-site.footer :site="$site" :form-token="$formToken" />

@endsection
