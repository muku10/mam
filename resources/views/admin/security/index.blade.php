@extends('layouts.admin')

@section('title', 'Security')

@section('breadcrumb')
  <x-admin.breadcrumb :items="[['label' => 'Security']]" />
@endsection

@section('content')
  <x-admin.page-header title="Security" subtitle="Password, two-factor authentication and active sessions." />

  <div class="grid gap-6 xl:grid-cols-2">
    <x-ui.card title="Change password" subtitle="Changing your password signs out your other sessions.">
      <form method="POST" action="{{ route('admin.security.password.update') }}" class="space-y-5">
        @csrf
        @method('PUT')
        <x-ui.form-group label="Current password" for="current_password" name="current_password">
          <x-ui.input name="current_password" type="password" required autocomplete="current-password" />
        </x-ui.form-group>
        <x-ui.form-group label="New password" for="password" name="password" hint="At least 12 characters with upper- and lower-case letters, a number and a symbol. Cannot match your last 5 passwords.">
          <x-ui.input name="password" type="password" required autocomplete="new-password" />
        </x-ui.form-group>
        <x-ui.form-group label="Confirm new password" for="password_confirmation" name="password_confirmation">
          <x-ui.input name="password_confirmation" type="password" required autocomplete="new-password" />
        </x-ui.form-group>
        <div class="flex justify-end"><x-ui.button>Update password</x-ui.button></div>
      </form>
    </x-ui.card>

    <x-ui.card title="Two-factor authentication" subtitle="Required for all admin accounts.">
      <dl class="space-y-3 text-sm">
        <div class="flex justify-between"><dt class="text-slate-500">Status</dt><dd><x-ui.badge variant="success">Enabled</x-ui.badge></dd></div>
        <div class="flex justify-between"><dt class="text-slate-500">Configured</dt><dd>{{ $admin->two_factor_confirmed_at?->toFormattedDateString() }}</dd></div>
        <div class="flex justify-between"><dt class="text-slate-500">Recovery codes left</dt><dd>
          <x-ui.badge :variant="$recoveryCodesLeft <= 2 ? 'warning' : 'neutral'">{{ $recoveryCodesLeft }}</x-ui.badge>
        </dd></div>
      </dl>
      <x-slot:footer>
        <div class="flex flex-wrap gap-2">
          <form method="POST" action="{{ route('admin.security.recovery-codes.regenerate') }}" data-confirm="Generate new recovery codes? Your old codes will stop working.">
            @csrf
            <x-ui.button variant="secondary" size="sm">Regenerate recovery codes</x-ui.button>
          </form>
          <x-ui.button variant="secondary" size="sm" :href="route('admin.security.two-factor.edit')">Use a new authenticator</x-ui.button>
        </div>
      </x-slot:footer>
    </x-ui.card>
  </div>

  <x-ui.card title="Active sessions" subtitle="Devices currently signed in to your account." class="mt-6">
    <x-slot:actions>
      <form method="POST" action="{{ route('admin.security.sessions.revoke-others') }}" data-confirm="Sign out all other sessions?">
        @csrf
        @method('DELETE')
        <x-ui.button variant="danger" size="sm">Sign out other sessions</x-ui.button>
      </form>
    </x-slot:actions>

    @forelse ($sessions as $session)
      <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 py-3 text-sm last:border-0">
        <div class="min-w-0">
          <p class="truncate text-slate-700" title="{{ $session['user_agent'] }}">{{ \Illuminate\Support\Str::limit($session['user_agent'], 90) }}</p>
          <p class="text-xs text-slate-400">{{ $session['ip_address'] ?? 'Unknown IP' }} · active {{ $session['last_active']->diffForHumans() }}</p>
        </div>
        @if ($session['is_current'])
          <x-ui.badge variant="success">This device</x-ui.badge>
        @else
          <form method="POST" action="{{ route('admin.security.sessions.revoke', $session['id']) }}" data-confirm="Sign out this session?">
            @csrf
            @method('DELETE')
            <x-ui.button variant="ghost" size="sm">Sign out</x-ui.button>
          </form>
        @endif
      </div>
    @empty
      <p class="text-sm text-slate-500">Session listing requires the database session driver.</p>
    @endforelse
  </x-ui.card>
@endsection
