{{-- Authenticated admin shell: sidebar + topbar + content. --}}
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
<body class="h-full">
  <x-ui.toasts />
  <div class="flex min-h-full">
    <x-admin.sidebar />

    <div class="flex min-w-0 flex-1 flex-col lg:pl-64">
      <x-admin.topbar />

      <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
        @hasSection('breadcrumb')
          @yield('breadcrumb')
        @endif

        @if ($errors->any() && ! isset($hideErrorSummary))
          <x-ui.alert variant="danger" class="mb-6" title="Please correct the errors below.">
            <ul class="mt-1 list-inside list-disc">
              @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
              @endforeach
            </ul>
          </x-ui.alert>
        @endif

        @yield('content')
      </main>
    </div>
  </div>
</body>
</html>
