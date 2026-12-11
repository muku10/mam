@extends($enrolment ? 'layouts.admin-auth' : 'layouts.admin')

@section('title', $enrolment ? 'Set up two-factor authentication' : 'Reconfigure two-factor authentication')
@if ($enrolment)
  @section('subtitle', 'Two-factor authentication is required for every admin account.')
@endif

@section('content')
  <div @class(['mx-auto max-w-xl rounded-xl border border-slate-200 bg-white p-6 shadow-sm' => ! $enrolment])>
    @unless ($enrolment)
      <h1 class="mb-4 text-xl font-semibold text-slate-900">Reconfigure two-factor authentication</h1>
      <x-ui.alert variant="warning" class="mb-5">Your current authenticator keeps working until you confirm the new one below. New recovery codes will replace the old ones.</x-ui.alert>
    @endunless

    <ol class="list-inside list-decimal space-y-2 text-sm text-slate-600">
      <li>Install an authenticator app (Google Authenticator, Microsoft Authenticator, 1Password, Authy…).</li>
      <li>Scan this QR code, or enter the key manually.</li>
      <li>Enter the 6-digit code the app shows.</li>
    </ol>

    <div class="my-5 flex flex-col items-center gap-3 rounded-lg bg-slate-50 p-4">
      <img src="{{ $qrCode }}" alt="QR code for your authenticator app" width="220" height="220" class="rounded bg-white p-2" />
      <p class="text-xs text-slate-500">Setup key</p>
      <code id="totp-secret" class="select-all break-all rounded bg-white px-3 py-1.5 text-center font-mono text-sm tracking-wider text-slate-800">{{ $secret }}</code>
      <button type="button" data-copy-target="#totp-secret" class="text-xs font-medium text-navy hover:underline">Copy key</button>
    </div>

    <form method="POST" action="{{ $action }}" class="space-y-5">
      @csrf
      @if ($method !== 'POST') @method($method) @endif
      <x-ui.form-group label="Code from your app" for="code" name="code">
        <x-ui.input name="code" inputmode="numeric" pattern="[0-9 ]*" autocomplete="one-time-code" autofocus required maxlength="10" />
      </x-ui.form-group>
      <x-ui.button class="w-full">Confirm and continue</x-ui.button>
    </form>
  </div>
@endsection
