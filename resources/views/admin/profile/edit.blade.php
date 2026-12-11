@extends('layouts.admin')

@section('title', 'Profile')

@section('breadcrumb')
  <x-admin.breadcrumb :items="[['label' => 'Profile']]" />
@endsection

@section('content')
  <x-admin.page-header title="Profile" subtitle="Your name and sign-in email. Saving requires password confirmation." />

  <x-ui.card class="max-w-2xl">
    <form method="POST" action="{{ route('admin.profile.update') }}" class="space-y-5">
      @csrf
      @method('PUT')
      <x-ui.form-group label="Name" for="name" name="name">
        <x-ui.input name="name" :value="$admin->name" required maxlength="120" autocomplete="name" />
      </x-ui.form-group>
      <x-ui.form-group label="Email address" for="email" name="email">
        <x-ui.input name="email" type="email" :value="$admin->email" required maxlength="255" autocomplete="email" />
      </x-ui.form-group>
      <div class="flex justify-end"><x-ui.button>Save profile</x-ui.button></div>
    </form>
  </x-ui.card>
@endsection
