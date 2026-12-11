@extends('layouts.site')

@php $page = $site['admission_rules_page']; @endphp

@section('title', $page['title'].' | '.$site['name'])
@section('description', $page['meta_description'])
@section('canonical', route('admission-rules'))

@section('content')
  <x-site.header :site="$site" />

  <x-site.page-hero
    :title="$page['title']"
    :image="$page['image']"
    :alt="$page['image_alt']"
    :crumbs="[['label' => 'Home', 'url' => route('home')], ['label' => $page['title']]]"
    short
  />

  <main class="doc-page">
    <x-site.document-sections :sections="$site['admission_rules']['sections']" />
  </main>

  <x-site.footer :site="$site" :form-token="$formToken" />
@endsection
