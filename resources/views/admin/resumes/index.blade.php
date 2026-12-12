@extends('layouts.admin')

@section('title', 'Resumes')

@section('breadcrumb')
  <x-admin.breadcrumb :items="[['label' => 'Resumes']]" />
@endsection

@section('content')
  <x-admin.page-header title="Resumes" subtitle="Job applications from the Resume page. Each one is also emailed to the school office." />

  <form method="GET" action="{{ route('admin.resumes.index') }}" class="mb-4 flex max-w-md gap-2" role="search">
    <label for="q" class="sr-only">Search by name, email, phone, position or subject</label>
    <x-ui.input name="q" id="q" type="search" :value="$search" placeholder="Name, email, phone, position or subject" maxlength="100" />
    <x-ui.button variant="secondary">Search</x-ui.button>
  </form>

  <x-admin.data-table :columns="['Applicant', 'Applied for', 'Received', '']" :paginator="$resumes" empty="No resumes yet.">
    @foreach ($resumes as $resume)
      <tr @class(['bg-cream/40' => $resume->read_at === null])>
        <td class="px-4 py-3">
          <a href="{{ route('admin.resumes.show', $resume) }}" @class(['text-navy underline-offset-2 hover:underline', 'font-semibold' => $resume->read_at === null])>{{ $resume->full_name }}</a>
          @if ($resume->read_at === null)<x-ui.badge variant="gold" class="ml-2">New</x-ui.badge>@endif
          <p class="text-xs text-slate-500">{{ $resume->email }} · {{ $resume->contact_number }}</p>
        </td>
        <td class="max-w-md px-4 py-3">
          <p class="text-slate-800">{{ $resume->applied_for }}</p>
          <p class="truncate text-xs text-slate-500">{{ $resume->teaching_subject }} · {{ $resume->qualification }}</p>
        </td>
        <td class="whitespace-nowrap px-4 py-3 text-slate-500" title="{{ $resume->created_at }}">{{ $resume->created_at?->diffForHumans() }}</td>
        <td class="px-4 py-3">
          <div class="flex justify-end gap-1">
            <x-ui.button variant="ghost" size="sm" :href="route('admin.resumes.download', $resume)">Download</x-ui.button>
            @can('delete', $resume)
              <form method="POST" action="{{ route('admin.resumes.destroy', $resume) }}" data-confirm="Delete this resume and its file?">
                @csrf
                @method('DELETE')
                <x-ui.button variant="ghost" size="sm">Delete</x-ui.button>
              </form>
            @endcan
          </div>
        </td>
      </tr>
    @endforeach
  </x-admin.data-table>
@endsection
