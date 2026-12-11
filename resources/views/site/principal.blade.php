@extends('layouts.site')

@php $page = $site['principal_page']; @endphp

@section('title', $page['title'].' | '.$site['name'])
@section('description', $page['meta_description'])
@section('canonical', route('principal'))

@section('content')
  <x-site.header :site="$site" />

  <x-site.page-hero
    :title="$page['title']"
    :image="$page['image']"
    :alt="$page['image_alt']"
    :crumbs="[['label' => 'Home', 'url' => route('home')], ['label' => $page['title']]]"
  />

  {{-- Same template as the homepage's principal block (shown as a card), own text. --}}
  <main class="inner-content">
    <x-site.principal-message :principal="$site['principal_page_message']" card />
  </main>

  <x-site.footer :site="$site" :form-token="$formToken" />
@endsection
