@extends('layouts.admin')

@section('title', 'Admin users')

@section('breadcrumb')
  <x-admin.breadcrumb :items="[['label' => 'Admin users']]" />
@endsection

@section('content')
  <x-admin.page-header title="Admin users" subtitle="Accounts that can sign in to this panel.">
    <x-slot:actions>
      @can('create', \App\Models\Admin::class)
        <x-ui.button :href="route('admin.admins.create')" icon="+">New admin</x-ui.button>
      @endcan
    </x-slot:actions>
  </x-admin.page-header>

  @if (session('temporary_password'))
    <x-ui.alert variant="warning" class="mb-6" title="Temporary password (shown once)">
      <p>Give these credentials to the admin through a secure channel. They must set up 2FA and change the password at first sign-in.</p>
      <p class="mt-2 font-mono">{{ session('temporary_password.email') }} · <span id="temp-password" class="select-all">{{ session('temporary_password.password') }}</span></p>
    </x-ui.alert>
  @endif

  <x-admin.data-table :columns="['Name', 'Email', 'Role', 'Status', 'Last sign-in', '']" :paginator="$admins">
    @foreach ($admins as $row)
      <tr>
        <td class="px-4 py-3 font-medium text-slate-800">{{ $row->name }}</td>
        <td class="px-4 py-3 text-slate-600">{{ $row->email }}</td>
        <td class="px-4 py-3"><x-ui.badge variant="navy" class="capitalize">{{ str_replace('-', ' ', (string) $row->primaryRole()) }}</x-ui.badge></td>
        <td class="px-4 py-3">
          @if ($row->isLocked())
            <x-ui.badge variant="danger">Locked</x-ui.badge>
          @elseif (! $row->is_active)
            <x-ui.badge>Inactive</x-ui.badge>
          @elseif (! $row->hasTwoFactorEnabled())
            <x-ui.badge variant="warning">2FA pending</x-ui.badge>
          @else
            <x-ui.badge variant="success">Active</x-ui.badge>
          @endif
        </td>
        <td class="px-4 py-3 text-slate-500">{{ $row->last_login_at?->diffForHumans() ?? 'Never' }}</td>
        <td class="px-4 py-3 text-right">
          @can('update', $row)
            <a href="{{ route('admin.admins.edit', $row) }}" class="text-sm font-medium text-navy hover:underline">Edit</a>
          @endcan
        </td>
      </tr>
    @endforeach
  </x-admin.data-table>
@endsection
