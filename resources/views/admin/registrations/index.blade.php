@extends('layouts.admin')

@section('title', 'Registrations')

@section('breadcrumb')
  <x-admin.breadcrumb :items="[['label' => 'Registrations']]" />
@endsection

@section('content')
  <x-admin.page-header title="Registrations" subtitle="Admission requests from the Online Registration page. The school office gets an email for each one." />

  <form method="GET" action="{{ route('admin.registrations.index') }}" class="mb-4 flex max-w-md gap-2" role="search">
    <label for="q" class="sr-only">Search by student, class, parent or father’s mobile</label>
    <x-ui.input name="q" id="q" type="search" :value="$search" placeholder="Student, class, parent or mobile" maxlength="100" />
    <x-ui.button variant="secondary">Search</x-ui.button>
  </form>

  <x-admin.data-table :columns="['Student', 'Class', 'Parents', 'Received', '']" :paginator="$registrations" empty="No registrations yet.">
    @foreach ($registrations as $registration)
      <tr @class(['bg-cream/40' => $registration->read_at === null])>
        <td class="px-4 py-3">
          <a href="{{ route('admin.registrations.show', $registration) }}" @class(['text-navy underline-offset-2 hover:underline', 'font-semibold' => $registration->read_at === null])>{{ $registration->full_name }}</a>
          @if ($registration->read_at === null)<x-ui.badge variant="gold" class="ml-2">New</x-ui.badge>@endif
          <p class="text-xs text-slate-500">Ref. #{{ $registration->reference }}</p>
        </td>
        <td class="px-4 py-3 text-slate-800">{{ $registration->class }}</td>
        <td class="px-4 py-3">
          <p class="text-slate-800">{{ $registration->father_name }} · {{ $registration->mother_name }}</p>
          <p class="text-xs text-slate-500">{{ $registration->father_mobile }}</p>
        </td>
        <td class="whitespace-nowrap px-4 py-3 text-slate-500" title="{{ $registration->created_at }}">{{ $registration->created_at?->diffForHumans() }}</td>
        <td class="px-4 py-3 text-right">
          @can('delete', $registration)
            <form method="POST" action="{{ route('admin.registrations.destroy', $registration) }}" data-confirm="Delete this registration and its files?">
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
