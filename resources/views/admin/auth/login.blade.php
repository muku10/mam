@extends('layouts.admin-auth')

@section('title', 'Sign in')
@section('subtitle', 'Authorised staff only. All activity is logged.')

@section('content')
  <form method="POST" action="{{ route('admin.login.store') }}" class="space-y-5" autocomplete="on">
    @csrf
    <x-ui.form-group label="Email address" for="email" name="email">
      <x-ui.input name="email" type="email" required autofocus autocomplete="username" maxlength="255" />
    </x-ui.form-group>
    <x-ui.form-group label="Password" for="password" name="password">
      <x-ui.input name="password" type="password" required autocomplete="current-password" maxlength="1024" />
    </x-ui.form-group>
    <x-ui.button class="w-full">Continue</x-ui.button>
  </form>
  <p class="mt-6 text-center text-xs text-slate-400">Forgotten your password? Ask a super-administrator to reset it.</p>
@endsection
