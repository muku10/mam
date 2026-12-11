@extends('layouts.admin')

@section('title', 'Messages')

@section('breadcrumb')
  <x-admin.breadcrumb :items="[['label' => 'Messages']]" />
@endsection

@section('content')
  <x-admin.page-header title="Messages" subtitle="Sent from the Contact Us page. Each one is also emailed to the school office." />

  <form method="GET" action="{{ route('admin.messages.index') }}" class="mb-4 flex max-w-md gap-2" role="search">
    <label for="q" class="sr-only">Search by name, email or subject</label>
    <x-ui.input name="q" id="q" type="search" :value="$search" placeholder="Search by name, email or subject" maxlength="100" />
    <x-ui.button variant="secondary">Search</x-ui.button>
  </form>

  <x-admin.data-table :columns="['From', 'Subject', 'Received', '']" :paginator="$messages" empty="No messages yet.">
    @foreach ($messages as $message)
      <tr @class(['bg-cream/40' => $message->read_at === null])>
        <td class="px-4 py-3">
          <p @class(['text-slate-800', 'font-semibold' => $message->read_at === null])>{{ $message->full_name }}</p>
          <p class="text-xs text-slate-500">{{ $message->email }}</p>
        </td>
        <td class="max-w-md px-4 py-3">
          <a href="{{ route('admin.messages.show', $message) }}" @class(['text-navy underline-offset-2 hover:underline', 'font-semibold' => $message->read_at === null])>{{ $message->subject }}</a>
          @if ($message->read_at === null)<x-ui.badge variant="gold" class="ml-2">New</x-ui.badge>@endif
          <p class="truncate text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($message->message, 90) }}</p>
        </td>
        <td class="whitespace-nowrap px-4 py-3 text-slate-500" title="{{ $message->created_at }}">{{ $message->created_at?->diffForHumans() }}</td>
        <td class="px-4 py-3 text-right">
          @can('delete', $message)
            <form method="POST" action="{{ route('admin.messages.destroy', $message) }}" data-confirm="Delete this message?">
              @csrf
              @method('DELETE')
              <x-ui.button variant="ghost" size="sm">Delete</x-ui.button>
            </form>
          @endcan
        </td>
      </tr>
    @endforeach
  </x-admin.data-table>
@endsection
