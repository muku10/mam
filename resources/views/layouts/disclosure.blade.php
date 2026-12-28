{{--
  Shared by Mandatory Public Disclosure, Fee Structure and Book List: banner,
  heading and tables. Extend it with ['page' => banner section] and fill
  @section('tables').
--}}
@extends('layouts.site')

@section('title', $page['title'].' | '.$site['name'])
@section('description', $page['meta_description'])
@section('canonical', route((string) request()->route()?->getName()))

@section('content')
  <x-site.header :site="$site" />

  <x-site.page-hero
    :title="$page['title']"
    :image="$page['image']"
    :alt="$page['image_alt']"
    :crumbs="[['label' => 'Home', 'url' => route('home')], ['label' => $page['title']]]"
    short
  />

  <main class="disclosure-page">
    <h2 class="disclosure-title">{{ $page['heading'] }}</h2>
    @yield('tables')
  </main>

  <x-site.footer :site="$site" :form-token="$formToken" />
@endsection
