@extends('layouts.admin')

@section('title', 'Audit entry #'.$activity->id)

@section('breadcrumb')
  <x-admin.breadcrumb :items="[['label' => 'Audit log', 'url' => route('admin.audit-log.index')], ['label' => '#'.$activity->id]]" />
@endsection

@section('content')
  <x-admin.page-header :title="'Audit entry #'.$activity->id" :subtitle="$activity->description" />

  <div class="grid gap-6 xl:grid-cols-2">
    <x-ui.card title="Summary">
      <dl class="space-y-3 text-sm">
        <div class="flex justify-between gap-4"><dt class="text-slate-500">When</dt><dd>{{ $activity->created_at?->toDayDateTimeString() }}</dd></div>
        <div class="flex justify-between gap-4"><dt class="text-slate-500">Log</dt><dd>{{ $activity->log_name }}</dd></div>
        <div class="flex justify-between gap-4"><dt class="text-slate-500">Event</dt><dd class="font-mono">{{ $activity->event }}</dd></div>
        <div class="flex justify-between gap-4"><dt class="text-slate-500">Performed by</dt><dd>{{ $activity->causer?->name ?? 'Anonymous / system' }}</dd></div>
        <div class="flex justify-between gap-4"><dt class="text-slate-500">Subject</dt><dd>{{ $activity->subject_type ? class_basename($activity->subject_type).' #'.$activity->subject_id : '—' }}</dd></div>
        <div class="flex justify-between gap-4"><dt class="text-slate-500">IP address</dt><dd class="font-mono">{{ $activity->properties?->get('ip', '—') ?? '—' }}</dd></div>
        <div class="gap-4"><dt class="text-slate-500">User agent</dt><dd class="mt-1 break-all text-xs text-slate-600">{{ $activity->properties?->get('user_agent', '—') ?? '—' }}</dd></div>
      </dl>
    </x-ui.card>

    <x-ui.card title="Changes and properties" subtitle="Before / after values and context, shown as escaped JSON.">
      @if ($activity->attribute_changes && $activity->attribute_changes->isNotEmpty())
        <p class="mb-1 text-xs font-medium uppercase text-slate-500">Attribute changes</p>
        <pre class="mb-4 overflow-x-auto rounded-lg bg-slate-900 p-4 text-xs text-slate-100">{{ json_encode($activity->attribute_changes, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
      @endif
      <p class="mb-1 text-xs font-medium uppercase text-slate-500">Properties</p>
      <pre class="overflow-x-auto rounded-lg bg-slate-900 p-4 text-xs text-slate-100">{{ json_encode($activity->properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
    </x-ui.card>
  </div>
@endsection
