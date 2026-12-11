@extends('layouts.site')

@php $page = $site['objectives_page']; @endphp

@section('title', $page['title'].' | '.$site['name'])
@section('description', $page['meta_description'])
@section('canonical', route('objectives'))

@section('content')
  <x-site.header :site="$site" />

  <x-site.page-hero
    :title="$page['title']"
    :image="$page['image']"
    :alt="$page['image_alt']"
    :crumbs="[['label' => 'Home', 'url' => route('home')], ['label' => $page['title']]]"
  />

  <main class="inner-content">
    @if ($visible['objectives_list'] ?? true)
      <x-site.split-row :row="$site['objectives_list']" compact />
    @endif
    @if ($visible['objectives_curriculum'] ?? true)
      <x-site.icon-callout :title="$site['objectives_curriculum']['title']" :text="$site['objectives_curriculum']['text']" :icon="$site['objectives_curriculum']['icon']" size="lg" heading="h2" />
    @endif
    @if ($visible['objectives_syllabus'] ?? true)
      <x-site.split-row :row="$site['objectives_syllabus']" id="syllabus" compact reverse />
    @endif
  </main>

  <x-site.footer :site="$site" :form-token="$formToken" />
@endsection
