@extends('layouts.site')

@php $page = $site['inspiration_page']; @endphp

@section('title', $page['title'].' | '.$site['name'])
@section('description', $page['meta_description'])
@section('canonical', route('inspiration'))

@section('content')
  <x-site.header :site="$site" />

  <x-site.page-hero
    :title="$page['title']"
    :image="$page['image']"
    :alt="$page['image_alt']"
    :crumbs="[['label' => 'Home', 'url' => route('home')], ['label' => $page['title']]]"
  />

  <main class="inner-content">
    <x-site.profile-feature :profile="$site['inspiration_profile']" />
  </main>

  <x-site.footer :site="$site" :form-token="$formToken" />
@endsection
