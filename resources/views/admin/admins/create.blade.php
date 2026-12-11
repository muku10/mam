@extends('layouts.admin')

@section('title', 'New admin')

@section('breadcrumb')
  <x-admin.breadcrumb :items="[['label' => 'Admin users', 'url' => route('admin.admins.index')], ['label' => 'New admin']]" />
@endsection

@section('content')
  <x-admin.page-header title="New admin" subtitle="A temporary password is generated and shown to you once." />

  <x-ui.card class="max-w-2xl">
    <form method="POST" action="{{ route('admin.admins.store') }}" class="space-y-5">
      @csrf
      <x-ui.form-group label="Name" for="name" name="name">
        <x-ui.input name="name" required maxlength="120" />
      </x-ui.form-group>
      <x-ui.form-group label="Email address" for="email" name="email">
        <x-ui.input name="email" type="email" required maxlength="255" />
      </x-ui.form-group>
      <x-ui.form-group label="Role" for="role" name="role" hint="Super admin: everything. Editor: site content and subscribers. Viewer: read-only.">
        <x-ui.select name="role" :options="$roles" value="viewer" required />
      </x-ui.form-group>
      <div class="flex justify-end gap-2">
        <x-ui.button variant="secondary" :href="route('admin.admins.index')">Cancel</x-ui.button>
        <x-ui.button>Create admin</x-ui.button>
      </div>
    </form>
  </x-ui.card>
@endsection
