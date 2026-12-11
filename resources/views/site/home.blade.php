@extends('layouts.site')

@section('canonical', rtrim((string) config('app.url'), '/').'/')

@section('content')
  <x-site.header :site="$site" />

  <main>
    @if ($visible['hero'] ?? true)
      <x-site.hero :hero="$site['hero']" />
    @endif
    @if ($visible['about'] ?? true)
      <x-site.about :about="$site['about']" />
    @endif
    @if ($visible['academics'] ?? true)
      <x-site.academics :academics="$site['academics']" />
    @endif
    @if ($visible['campus'] ?? true)
      <x-site.campus-life :campus="$site['campus']" />
    @endif
    @if ($visible['news'] ?? true)
      <x-site.news :news="$site['news']" />
    @endif
    @if ($visible['principal'] ?? true)
      <x-site.principal-message :principal="$site['principal']" />
    @endif
    @if ($visible['birthdays'] ?? true)
      <x-site.birthdays :birthdays="$site['birthdays']" />
    @endif
    @if ($visible['gallery'] ?? true)
      <x-site.gallery :gallery="$site['gallery']" />
    @endif
    @if ($visible['admission'] ?? true)
      <x-site.admission-cta :admission="$site['admission']" />
    @endif
  </main>

  <x-site.footer :site="$site" :form-token="$formToken" />

  <x-site.whatsapp-button :url="$site['contact']['whatsapp_url']" />
@endsection
