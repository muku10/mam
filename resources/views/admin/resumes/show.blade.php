@extends('layouts.admin')

@php
    $application = [
        'Applied for' => $resume->applied_for,
        'Teaching subject' => $resume->teaching_subject,
        'Qualification' => $resume->qualification,
        'Experience' => $resume->experience,
        'Previous school' => $resume->previous_school,
    ];
    $applicant = [
        'Name' => $resume->full_name,
        'Phone' => $resume->contact_number,
        'Alternative phone' => $resume->alternate_number,
        'Email' => $resume->email,
        'Date of birth' => $resume->date_of_birth->format('j F Y'),
        'Gender' => $resume->gender ?? '—',
        'Father’s name' => $resume->father_name,
        'Locality' => $resume->locality,
        'IP address' => $resume->ip_address ?? '—',
    ];
@endphp

@section('title', $resume->full_name)

@section('breadcrumb')
  <x-admin.breadcrumb :items="[['label' => 'Resumes', 'url' => route('admin.resumes.index')], ['label' => '#'.$resume->id]]" />
@endsection

@section('content')
  <x-admin.page-header :title="$resume->full_name" :subtitle="$resume->applied_for.' · '.$resume->created_at?->toDayDateTimeString()">
    <x-slot:actions>
      <x-ui.button :href="route('admin.resumes.download', $resume)" icon="⤓">Download resume</x-ui.button>
      <x-ui.button variant="secondary" :href="$replyUrl" icon="↩">Reply by email</x-ui.button>
      @can('delete', $resume)
        <form method="POST" action="{{ route('admin.resumes.destroy', $resume) }}" data-confirm="Delete this resume and its file?">
          @csrf
          @method('DELETE')
          <x-ui.button variant="danger">Delete</x-ui.button>
        </form>
      @endcan
    </x-slot:actions>
  </x-admin.page-header>

  <div class="grid gap-6 xl:grid-cols-2">
    <x-ui.card title="Application">
      <dl class="space-y-3 text-sm">
        @foreach ($application as $label => $value)
          <div class="flex justify-between gap-4"><dt class="shrink-0 text-slate-500">{{ $label }}</dt><dd class="min-w-0 break-words text-right">{{ $value }}</dd></div>
        @endforeach
        {{-- Visitor text: escaped, line breaks kept by CSS. --}}
        <div><dt class="text-slate-500">Remarks</dt><dd class="mt-1 whitespace-pre-line break-words leading-relaxed text-slate-800">{{ $resume->remarks }}</dd></div>
      </dl>
    </x-ui.card>

    <x-ui.card title="Applicant">
      <dl class="space-y-3 text-sm">
        @foreach ($applicant as $label => $value)
          <div class="flex justify-between gap-4"><dt class="shrink-0 text-slate-500">{{ $label }}</dt><dd class="min-w-0 break-words text-right">{{ $value }}</dd></div>
        @endforeach
      </dl>
    </x-ui.card>
  </div>
@endsection
