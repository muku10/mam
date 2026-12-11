{{-- Shared error page. Deliberately reveals nothing about the application. --}}
<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="robots" content="noindex" />
    <meta property="csp-nonce" nonce="{{ Vite::cspNonce() }}" />
    <title>@yield('code') · {{ config('site.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}" />
    @vite(['resources/css/site/app.css'])
  </head>
  <body class="overflow-x-hidden bg-cream">
    <main class="container-page flex min-h-screen flex-col items-center justify-center py-16 text-center">
      <img src="{{ asset('images/site/crest.png') }}" alt="{{ config('site.name') }} crest" class="h-28 w-auto" />
      <p class="eyebrow mt-8">Error @yield('code')</p>
      <h1 class="section-title mt-2 text-navy">@yield('title')</h1>
      <p class="mt-5 max-w-xl text-black/60">@yield('message')</p>
      <a href="{{ url('/') }}" class="gold-button mt-8 text-black">Back to homepage</a>
    </main>
  </body>
</html>
