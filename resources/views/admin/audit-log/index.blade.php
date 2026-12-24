@extends('layouts.admin')

@section('title', 'Audit log')

@section('breadcrumb')
  <x-admin.breadcrumb :items="[['label' => 'Audit log']]" />
@endsection

@section('content')
  <x-admin.page-header title="Audit log" subtitle="Read-only record of sign-ins, security events and admin actions." />

  <form method="GET" action="{{ route('admin.audit-log.index') }}" class="mb-4 flex flex-wrap items-end gap-3">
    <x-ui.form-group label="Log" for="log" class="w-44">
      <x-ui.select name="log" :options="['' => 'All', 'security' => 'Security', 'admin' => 'Admin actions']" :value="$log" />
    </x-ui.form-group>
    <x-ui.form-group label="Event starts with" for="event" class="w-64">
      <x-ui.input name="event" :value="$event" placeholder="e.g. admin.login" maxlength="100" />
    </x-ui.form-group>
    <x-ui.button variant="secondary">Filter</x-ui.button>
  </form>

  <x-admin.data-table :columns="['When', 'Event', 'Description', 'Admin', 'IP', '']" :paginator="$activities" empty="No activity recorded yet.">
    @foreach ($activities as $activity)
      <tr>
        <td class="whitespace-nowrap px-4 py-3 text-slate-500" title="{{ $activity->created_at }}">{{ $activity->created_at?->format('d M Y H:i') }}</td>
        <td class="px-4 py-3"><x-ui.badge :variant="str_contains((string) $activity->event, 'failed') || str_contains((string) $activity->event, 'locked') ? 'danger' : 'neutral'" class="font-mono">{{ $activity->event }}</x-ui.badge></td>
        <td class="px-4 py-3 text-slate-700">{{ $activity->description }}</td>
        <td class="px-4 py-3 text-slate-600">{{ $activity->causer?->name ?? '—' }}</td>
        <td class="px-4 py-3 font-mono text-xs text-slate-500">{{ $activity->properties?->get('ip', '—') ?? '—' }}</td>
        <td class="px-4 py-3 text-right"><a href="{{ route('admin.audit-log.show', $activity) }}" class="text-sm font-medium text-navy hover:underline">Details</a></td>
      </tr>
    @endforeach
  </x-admin.data-table>
@endsection
