@extends('layouts.admin')

@section('title', 'Edit admin')

@section('breadcrumb')
  <x-admin.breadcrumb :items="[['label' => 'Admin users', 'url' => route('admin.admins.index')], ['label' => $admin->name]]" />
@endsection

@section('content')
  <x-admin.page-header :title="$admin->name" :subtitle="$admin->email" />

  @if (session('temporary_password'))
    <x-ui.alert variant="warning" class="mb-6" title="Temporary password (shown once)">
      <p class="font-mono"><span class="select-all">{{ session('temporary_password.password') }}</span></p>
    </x-ui.alert>
  @endif

  <div class="grid gap-6 xl:grid-cols-3">
    <x-ui.card title="Account details" class="xl:col-span-2">
      <form method="POST" action="{{ route('admin.admins.update', $admin) }}" class="space-y-5">
        @csrf
        @method('PUT')
        <x-ui.form-group label="Name" for="name" name="name">
          <x-ui.input name="name" :value="$admin->name" required maxlength="120" />
        </x-ui.form-group>
        <x-ui.form-group label="Email address" for="email" name="email">
          <x-ui.input name="email" type="email" :value="$admin->email" required maxlength="255" />
        </x-ui.form-group>
        @unless ($isSelf)
          <x-ui.form-group label="Role" for="role" name="role">
            <x-ui.select name="role" :options="$roles" :value="$admin->primaryRole()" />
          </x-ui.form-group>
          <x-ui.checkbox name="is_active" label="Account is active (can sign in)" :checked="$admin->is_active" />
        @else
          <p class="text-sm text-slate-500">You cannot change your own role or status.</p>
        @endunless
        <div class="flex justify-end"><x-ui.button>Save changes</x-ui.button></div>
      </form>
    </x-ui.card>

    <div class="space-y-6">
      @can('manageSecurity', $admin)
        <x-ui.card title="Security">
          <dl class="mb-4 space-y-2 text-sm">
            <div class="flex justify-between"><dt class="text-slate-500">2FA</dt><dd>{{ $admin->hasTwoFactorEnabled() ? 'Enabled' : 'Not set up' }}</dd></div>
            <div class="flex justify-between"><dt class="text-slate-500">Failed attempts</dt><dd>{{ $admin->failed_login_attempts }}</dd></div>
            <div class="flex justify-between"><dt class="text-slate-500">Locked</dt><dd>{{ $admin->locked_at?->toDayDateTimeString() ?? 'No' }}</dd></div>
          </dl>
          <div class="flex flex-col gap-2">
            @if ($admin->isLocked())
              <form method="POST" action="{{ route('admin.admins.unlock', $admin) }}">
                @csrf
                <x-ui.button variant="secondary" size="sm" class="w-full">Unlock account</x-ui.button>
              </form>
            @endif
            <form method="POST" action="{{ route('admin.admins.reset-password', $admin) }}" data-confirm="Reset this admin's password? Their sessions will be signed out.">
              @csrf
              <x-ui.button variant="secondary" size="sm" class="w-full">Reset password</x-ui.button>
            </form>
            <form method="POST" action="{{ route('admin.admins.reset-two-factor', $admin) }}" data-confirm="Reset two-factor authentication? They must enrol again at next sign-in.">
              @csrf
              <x-ui.button variant="secondary" size="sm" class="w-full">Reset 2FA</x-ui.button>
            </form>
          </div>
        </x-ui.card>
      @endcan

      @can('delete', $admin)
        <x-ui.card title="Danger zone">
          <form method="POST" action="{{ route('admin.admins.destroy', $admin) }}" data-confirm="Permanently delete this admin account?">
            @csrf
            @method('DELETE')
            <x-ui.button variant="danger" size="sm" class="w-full">Delete admin</x-ui.button>
          </form>
        </x-ui.card>
      @endcan
    </div>
  </div>
@endsection
