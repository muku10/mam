@extends('layouts.admin')

@section('title', $message->subject)

@section('breadcrumb')
  <x-admin.breadcrumb :items="[['label' => 'Messages', 'url' => route('admin.messages.index')], ['label' => '#'.$message->id]]" />
@endsection

@section('content')
  <x-admin.page-header :title="$message->subject" :subtitle="'From '.$message->full_name.' · '.$message->created_at?->toDayDateTimeString()">
    <x-slot:actions>
      <x-ui.button :href="$replyUrl" icon="↩">Reply by email</x-ui.button>
      @can('delete', $message)
        <form method="POST" action="{{ route('admin.messages.destroy', $message) }}" data-confirm="Delete this message?">
          @csrf
          @method('DELETE')
          <x-ui.button variant="danger">Delete</x-ui.button>
        </form>
      @endcan
    </x-slot:actions>
  </x-admin.page-header>

  <div class="grid gap-6 xl:grid-cols-[2fr_1fr]">
    <x-ui.card title="Message">
      {{-- Visitor text: escaped, line breaks kept by CSS. --}}
      <div class="whitespace-pre-line break-words text-sm leading-relaxed text-slate-800">{{ $message->message }}</div>
    </x-ui.card>

    <x-ui.card title="Sender">
      <dl class="space-y-3 text-sm">
        <div class="flex justify-between gap-4"><dt class="text-slate-500">Name</dt><dd>{{ $message->full_name }}</dd></div>
        <div class="flex justify-between gap-4"><dt class="text-slate-500">Email</dt><dd class="break-all">{{ $message->email }}</dd></div>
        <div class="flex justify-between gap-4"><dt class="text-slate-500">Received</dt><dd>{{ $message->created_at?->toDayDateTimeString() }}</dd></div>
        <div class="flex justify-between gap-4"><dt class="text-slate-500">IP address</dt><dd class="font-mono">{{ $message->ip_address ?? '—' }}</dd></div>
        <div><dt class="text-slate-500">User agent</dt><dd class="mt-1 break-all text-xs text-slate-600">{{ $message->user_agent ?? '—' }}</dd></div>
      </dl>
    </x-ui.card>
  </div>
@endsection
