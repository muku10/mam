@extends('layouts.admin')

@section('title', 'Newsletter subscribers')

@section('breadcrumb')
  <x-admin.breadcrumb :items="[['label' => 'Subscribers']]" />
@endsection

@section('content')
  <x-admin.page-header title="Newsletter subscribers" subtitle="Sign-ups from the homepage footer form." />

  <form method="GET" action="{{ route('admin.subscribers.index') }}" class="mb-4 flex max-w-md gap-2" role="search">
    <label for="q" class="sr-only">Search by email</label>
    <x-ui.input name="q" id="q" type="search" :value="$search" placeholder="Search by email" maxlength="100" />
    <x-ui.button variant="secondary">Search</x-ui.button>
  </form>

  <x-admin.data-table :columns="['Email', 'Subscribed', 'IP address', '']" :paginator="$subscribers" empty="No subscribers yet.">
    @foreach ($subscribers as $subscriber)
      <tr>
        <td class="px-4 py-3 font-medium text-slate-800">{{ $subscriber->email }}</td>
        <td class="px-4 py-3 text-slate-500" title="{{ $subscriber->created_at }}">{{ $subscriber->created_at?->toFormattedDateString() }}</td>
        <td class="px-4 py-3 font-mono text-xs text-slate-500">{{ $subscriber->ip_address }}</td>
        <td class="px-4 py-3 text-right">
          @can('delete', $subscriber)
            <form method="POST" action="{{ route('admin.subscribers.destroy', $subscriber) }}" data-confirm="Remove this subscriber?">
              @csrf
              @method('DELETE')
              <x-ui.button variant="ghost" size="sm">Remove</x-ui.button>
            </form>
          @endcan
        </td>
      </tr>
    @endforeach
  </x-admin.data-table>
@endsection
