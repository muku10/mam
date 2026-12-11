@extends('layouts.site')

@php $page = $site['alumni_page']; @endphp

@section('title', $page['title'].' | '.$site['name'])
@section('description', $page['meta_description'])
@section('canonical', route('alumni'))

@section('content')
  <x-site.header :site="$site" />

  <x-site.page-hero
    :title="$page['title']"
    :image="$page['image']"
    :alt="$page['image_alt']"
    :crumbs="[['label' => 'Home', 'url' => route('home')], ['label' => $page['title']]]"
    short
  />

  <main>
    <ul class="people-grid" aria-label="Alumni achievements">
      @foreach ($site['alumni_list']['people'] as $person)
        <x-site.person-card :photo="$person['photo']" :name="$person['name']" :text="$person['text'] ?? ''" />
      @endforeach
    </ul>
  </main>

  <x-site.footer :site="$site" :form-token="$formToken" />
@endsection
