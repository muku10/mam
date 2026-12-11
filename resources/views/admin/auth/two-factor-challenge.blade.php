@extends('layouts.admin-auth')

@section('title', 'Two-factor verification')
@section('subtitle', 'Enter the 6-digit code from your authenticator app.')

@section('content')
  <form method="POST" action="{{ route('admin.two-factor.challenge.store') }}" class="space-y-5">
    @csrf
    <x-ui.form-group label="Authentication code" for="code" name="code">
      <x-ui.input name="code" inputmode="numeric" pattern="[0-9 ]*" autocomplete="one-time-code" autofocus maxlength="10" />
    </x-ui.form-group>

    <details class="rounded-lg border border-slate-200 px-4 py-3 text-sm">
      <summary class="cursor-pointer font-medium text-slate-700">Use a recovery code instead</summary>
      <x-ui.form-group label="Recovery code" for="recovery_code" name="recovery_code" class="mt-3" hint="Each recovery code works once.">
        <x-ui.input name="recovery_code" autocomplete="off" maxlength="32" />
      </x-ui.form-group>
    </details>

    <x-ui.button class="w-full">Verify and sign in</x-ui.button>
  </form>
  <p class="mt-6 text-center text-sm"><a href="{{ route('admin.login') }}" class="text-slate-500 hover:text-navy">Cancel</a></p>
@endsection
