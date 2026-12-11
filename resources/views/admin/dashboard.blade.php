@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
  <x-admin.page-header title="Dashboard" :subtitle="'Welcome back, '.auth('admin')->user()->name.'.'" />

  @if ($recoveryCodesLeft <= 2)
    <x-ui.alert variant="warning" class="mb-6">
      You have {{ $recoveryCodesLeft }} recovery code(s) left.
      <a href="{{ route('admin.security.index') }}" class="font-medium underline">Generate new codes</a>.
    </x-ui.alert>
  @endif

  @if ($stats !== [])
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
      @foreach ($stats as $stat)
        <x-admin.stat-card :title="$stat['label']" :value="number_format($stat['value'])" :subtitle="$stat['hint']" />
      @endforeach
    </div>
  @endif

  <x-ui.card title="Your recent activity" subtitle="Sign-ins and changes made with your account." class="mt-6">
    @forelse ($recentActivity as $activity)
      <div class="flex items-center justify-between gap-4 border-b border-slate-100 py-2.5 text-sm last:border-0">
        <span class="text-slate-700">{{ $activity->description }}</span>
        <span class="shrink-0 text-xs text-slate-400" title="{{ $activity->created_at }}">{{ $activity->created_at?->diffForHumans() }}</span>
      </div>
    @empty
      <p class="text-sm text-slate-500">No activity recorded yet.</p>
    @endforelse
  </x-ui.card>
@endsection
