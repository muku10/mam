@extends('layouts.site')

@php $page = $site['vision_page']; @endphp

@section('title', $page['title'].' | '.$site['name'])
@section('description', $page['meta_description'])
@section('canonical', route('vision'))

@section('content')
  <x-site.header :site="$site" />

  <x-site.page-hero
    :title="$page['title']"
    :image="$page['image']"
    :alt="$page['image_alt']"
    :crumbs="[['label' => 'Home', 'url' => route('home')], ['label' => $page['title']]]"
  />

  <main class="inner-content">
    @if ($visible['vision_statement'] ?? true)
      <x-site.split-row :row="$site['vision_statement']" tone="blue" />
    @endif
    @if ($visible['mission_statement'] ?? true)
      <x-site.split-row :row="$site['mission_statement']" tone="gold" reverse />
    @endif
  </main>

  <x-site.footer :site="$site" :form-token="$formToken" />
@endsection
