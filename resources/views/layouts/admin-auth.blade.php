{{-- Minimal layout for sign-in, 2FA, password change and confirmation screens. --}}
<!doctype html>
<html lang="en" class="h-full">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="robots" content="noindex, nofollow" />
  <meta name="referrer" content="same-origin" />
  <meta property="csp-nonce" nonce="{{ Vite::cspNonce() }}" />
  <title>@yield('title') · {{ config('app.name') }} Admin</title>
  <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}" />
  @vite(['resources/css/admin/app.css', 'resources/js/admin/app.js'])
</head>
<body class="flex min-h-full items-center justify-center bg-gradient-to-br from-navy to-deep px-4 py-10">
  <x-ui.toasts />
  <main class="w-full max-w-md">
    <div class="mb-6 flex flex-col items-center text-center text-white">
      <img src="{{ asset('images/site/crest.png') }}" alt="" class="h-16 w-auto" />
      <p class="mt-3 text-sm font-medium tracking-wide text-gold-light">{{ config('app.name') }}</p>
    </div>
    <div class="rounded-2xl bg-white p-7 shadow-2xl sm:p-8">
      <h1 class="text-xl font-semibold text-slate-900">@yield('title')</h1>
      @hasSection('subtitle')
        <p class="mt-1 text-sm text-slate-500">@yield('subtitle')</p>
      @endif

      <div class="mt-6">
        @yield('content')
      </div>
    </div>
  </main>
</body>
</html>
