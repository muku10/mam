@php
    // Admin-edited SEO when a page passes $site (homepage), config defaults otherwise.
    $seo = array_replace((array) config('site.seo'), (array) (($site ?? [])['seo'] ?? []));
    $baseUrl = rtrim((string) config('app.url'), '/');
    // @section('title', $value) already escapes its value; decode once so {{ }} below
    // escapes exactly once (otherwise "&" renders as "&amp;amp;").
    $section = static fn (string $name): string => trim(html_entity_decode($__env->yieldContent($name), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    $pageTitle = $section('title') ?: $seo['title'];
    $pageDescription = $section('description') ?: $seo['description'];
    $canonical = $section('canonical') ?: $baseUrl.'/';
    $ogImage = str_starts_with($seo['og_image'], 'storage/') && \App\Support\SiteImage::isRemote($seo['og_image'])
        ? \App\Support\SiteImage::url($seo['og_image'])
        : $baseUrl.'/'.ltrim($seo['og_image'], '/');
@endphp
<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta property="csp-nonce" nonce="{{ Vite::cspNonce() }}" />
    @if ($imageOrigin = \App\Support\SiteImage::remoteOrigin())
      <link rel="preconnect" href="{{ $imageOrigin }}" />
    @endif
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $pageDescription }}" />
    <link rel="canonical" href="{{ $canonical }}" />
    @hasSection('robots')
      <meta name="robots" content="@yield('robots')" />
    @endif

    <meta property="og:type" content="website" />
    <meta property="og:site_name" content="{{ config('site.name') }}" />
    <meta property="og:title" content="{{ $pageTitle }}" />
    <meta property="og:description" content="{{ $pageDescription }}" />
    <meta property="og:url" content="{{ $canonical }}" />
    <meta property="og:image" content="{{ $ogImage }}" />
    <meta property="og:locale" content="{{ $seo['locale'] }}" />
    <meta name="twitter:card" content="summary_large_image" />

    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}" />
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}" />
    <meta name="theme-color" content="#071f3d" />

    @vite(['resources/css/site/app.css', 'resources/js/site/app.js'])
  </head>
  <body class="overflow-x-hidden bg-white">
    <x-site.loader />
    @yield('content')
  </body>
</html>
