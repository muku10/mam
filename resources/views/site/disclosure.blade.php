@extends('layouts.site')

@php $page = $site['disclosure_page']; @endphp

@section('title', $page['title'].' | '.$site['name'])
@section('description', $page['meta_description'])
@section('canonical', route('disclosure'))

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

    <x-site.disclosure-section id="general" icon="🏫" :heading="$site['disclosure_general']['heading']" :rows="$site['disclosure_general']['rows']" />
    <x-site.disclosure-section id="documents" icon="📄" :heading="$site['disclosure_documents']['heading']" :rows="$site['disclosure_documents']['rows']" />
    <x-site.disclosure-section id="academic" icon="🎓" :heading="$site['disclosure_academic']['heading']" :rows="$site['disclosure_academic']['rows']" />

    <div class="disclosure-columns">
      <x-site.disclosure-section id="class-x" icon="📈" results :heading="$site['disclosure_class_x']['heading']" :rows="$site['disclosure_class_x']['rows']" />
      <x-site.disclosure-section id="class-xii" icon="📈" results :heading="$site['disclosure_class_xii']['heading']" :rows="$site['disclosure_class_xii']['rows']" />
      <x-site.disclosure-section id="staff" icon="👥" :heading="$site['disclosure_staff']['heading']" :rows="$site['disclosure_staff']['rows']" />
      <x-site.disclosure-section id="infrastructure" icon="🏫" :heading="$site['disclosure_infrastructure']['heading']" :rows="$site['disclosure_infrastructure']['rows']" />
    </div>
  </main>

  <x-site.footer :site="$site" :form-token="$formToken" />
@endsection
