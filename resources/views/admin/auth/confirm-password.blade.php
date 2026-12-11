@extends('layouts.admin-auth')

@section('title', 'Confirm your password')
@section('subtitle', 'This is a sensitive action. Please confirm your password to continue.')

@section('content')
  <form method="POST" action="{{ route('admin.password.confirm.store') }}" class="space-y-5">
    @csrf
    <x-ui.form-group label="Password" for="password" name="password">
      <x-ui.input name="password" type="password" required autofocus autocomplete="current-password" />
    </x-ui.form-group>
    <x-ui.button class="w-full">Confirm</x-ui.button>
  </form>
  <p class="mt-6 text-center text-sm"><a href="{{ route('admin.dashboard') }}" class="text-slate-500 hover:text-navy">Back to dashboard</a></p>
@endsection
