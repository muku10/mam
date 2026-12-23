@extends('layouts.admin')

@php
    $groups = [
        'Student' => [
            'Name' => $registration->full_name,
            'Class' => $registration->class,
            'Gender' => $registration->gender,
            'Date of birth' => $registration->date_of_birth?->format('j F Y'),
            'Aadhaar number' => $registration->aadhaar_number === null ? null : trim(chunk_split($registration->aadhaar_number, 4, ' ')),
            'Category' => $registration->category,
            'Religion' => $registration->religion,
            'Medical history' => $registration->medical_history,
        ],
        'Family' => [
            'Father' => $registration->father_name,
            'Father’s mobile' => $registration->father_mobile,
            'Father’s occupation' => $registration->father_occupation,
            'Father’s qualification' => $registration->father_qualification,
            'Mother' => $registration->mother_name,
            'Mother’s mobile' => $registration->mother_mobile,
            'Mother’s occupation' => $registration->mother_occupation,
            'Mother’s qualification' => $registration->mother_qualification,
            'Family income' => $registration->family_income,
            'Alternate contact' => $registration->alternate_contact,
            'Address' => $registration->address,
        ],
        'Previous school' => [
            'School' => $registration->previous_school,
            'Previous class' => $registration->previous_class,
            'Reason for leaving' => $registration->leaving_reason,
            'Total marks' => $registration->total_marks,
            'Obtained marks' => $registration->obtained_marks,
            'Percentage' => $registration->percentage === null ? null : $registration->percentage.'%',
        ],
    ];
@endphp

@section('title', $registration->full_name)

@section('breadcrumb')
  <x-admin.breadcrumb :items="[['label' => 'Registrations', 'url' => route('admin.registrations.index')], ['label' => '#'.$registration->reference]]" />
@endsection

@section('content')
  <x-admin.page-header :title="$registration->full_name" :subtitle="$registration->class.' · Ref. #'.$registration->reference.' · '.$registration->created_at?->toDayDateTimeString()">
    <x-slot:actions>
      <x-ui.button :href="'tel:+91'.$registration->father_mobile" icon="✆">Call father</x-ui.button>
      @can('delete', $registration)
        <form method="POST" action="{{ route('admin.registrations.destroy', $registration) }}" data-confirm="Delete this registration and its files?">
          @csrf
          @method('DELETE')
          <x-ui.button variant="danger">Delete</x-ui.button>
        </form>
      @endcan
    </x-slot:actions>
  </x-admin.page-header>

  <div class="grid items-start gap-6 xl:grid-cols-2">
    @foreach ($groups as $title => $rows)
      <x-ui.card :title="$title">
        <dl class="space-y-3 text-sm">
          @foreach ($rows as $label => $value)
            <div class="flex justify-between gap-4"><dt class="shrink-0 text-slate-500">{{ $label }}</dt><dd class="min-w-0 break-words text-right">{{ $value ?? '—' }}</dd></div>
          @endforeach
        </dl>
      </x-ui.card>
    @endforeach

    <x-ui.card title="Files">
      <div class="space-y-4 text-sm">
        @if ($registration->photo_path)
          <img src="{{ route('admin.registrations.download', [$registration, 'photo']) }}" alt="Photo of {{ $registration->full_name }}" class="max-h-56 rounded-lg border border-slate-200" />
          <x-ui.button variant="secondary" size="sm" :href="route('admin.registrations.download', [$registration, 'photo'])" icon="⤓">Download photo</x-ui.button>
        @endif
        @if ($registration->dmc_path)
          <x-ui.button variant="secondary" size="sm" :href="route('admin.registrations.download', [$registration, 'dmc'])" icon="⤓">Download DMC</x-ui.button>
        @endif
        @if (! $registration->photo_path && ! $registration->dmc_path)
          <p class="text-slate-500">No files were uploaded.</p>
        @endif
      </div>
    </x-ui.card>
  </div>
@endsection
