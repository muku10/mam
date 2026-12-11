@extends('layouts.admin-auth')

@section('title', 'Choose a new password')
@section('subtitle', 'Your account uses a temporary password. Choose a new one to continue.')

@section('content')
  <form method="POST" action="{{ route('admin.password.force.update') }}" class="space-y-5">
    @csrf
    @method('PUT')
    <x-ui.form-group label="Current (temporary) password" for="current_password" name="current_password">
      <x-ui.input name="current_password" type="password" required autocomplete="current-password" />
    </x-ui.form-group>
    <x-ui.form-group label="New password" for="password" name="password" hint="At least 12 characters with upper- and lower-case letters, a number and a symbol. Must not appear in known data breaches or match your last 5 passwords.">
      <x-ui.input name="password" type="password" required autocomplete="new-password" />
    </x-ui.form-group>
    <x-ui.form-group label="Confirm new password" for="password_confirmation" name="password_confirmation">
      <x-ui.input name="password_confirmation" type="password" required autocomplete="new-password" />
    </x-ui.form-group>
    <x-ui.button class="w-full">Change password</x-ui.button>
  </form>
  <form method="POST" action="{{ route('admin.logout') }}" class="mt-4 text-center">
    @csrf
    <button class="text-sm text-slate-500 hover:text-navy">Sign out</button>
  </form>
@endsection
