@extends('layouts.admin-auth')

@section('title', 'Save your recovery codes')
@section('subtitle', 'Each code can be used once if you lose access to your authenticator. They will not be shown again.')

@section('content')
  <x-ui.alert variant="warning">Store these codes in a password manager or print them and keep them somewhere safe.</x-ui.alert>
  <ul id="recovery-codes" class="mt-5 grid grid-cols-2 gap-2 rounded-lg bg-slate-50 p-4 font-mono text-sm text-slate-800">
    @foreach ($codes as $code)
      <li class="rounded bg-white px-3 py-1.5 text-center">{{ $code }}</li>
    @endforeach
  </ul>
  <div class="mt-4 flex gap-3">
    <x-ui.button type="button" variant="secondary" size="sm" data-copy-target="#recovery-codes">Copy</x-ui.button>
    <x-ui.button type="button" variant="secondary" size="sm" data-print>Print</x-ui.button>
  </div>
  <x-ui.button :href="route('admin.dashboard')" class="mt-6 w-full">I have saved my codes</x-ui.button>
@endsection
