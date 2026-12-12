@extends('layouts.site')

@php
    $page = $site['resume_page'];
    $sent = session('resume_status') === true;
    $maxKilobytes = \App\Http\Requests\Site\ResumeRequest::MAX_FILE_KILOBYTES;
    $phone = ['type' => 'tel', 'max' => 10, 'inputmode' => 'numeric', 'pattern' => '[0-9]{10}', 'title' => '10-digit phone number'];
    // In the design's order: two columns, remarks across both.
    $fields = [
        ['name' => 'full_name', 'label' => 'Full Name', 'max' => 120, 'auto' => 'name'],
        ['name' => 'date_of_birth', 'label' => 'DOB', 'type' => 'date', 'auto' => 'bday'],
        ['name' => 'gender', 'label' => 'Gender', 'type' => 'select', 'options' => \App\Models\Resume::GENDERS, 'empty' => 'Select Value', 'required' => false],
        ['name' => 'father_name', 'label' => 'Father Name', 'max' => 120],
        ['name' => 'contact_number', 'label' => 'Contact Number', 'auto' => 'tel-national'] + $phone,
        ['name' => 'alternate_number', 'label' => 'Alternative Contact Number'] + $phone,
        ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'max' => 254, 'auto' => 'email'],
        ['name' => 'applied_for', 'label' => 'Applied For', 'max' => 120],
        ['name' => 'experience', 'label' => 'Experience', 'max' => 120],
        ['name' => 'qualification', 'label' => 'Qualification', 'max' => 160],
        ['name' => 'teaching_subject', 'label' => 'Teaching Subject(s)', 'type' => 'select', 'options' => $page['subjects'], 'empty' => 'Select Subjects'],
        ['name' => 'previous_school', 'label' => 'Previous School', 'max' => 160],
        ['name' => 'locality', 'label' => 'Locality', 'max' => 120, 'auto' => 'address-level2'],
        ['name' => 'resume', 'label' => 'Resume File', 'type' => 'file'],
        ['name' => 'remarks', 'label' => 'Remarks', 'type' => 'textarea', 'max' => 2000],
    ];
@endphp

@section('title', $page['title'].' | '.$site['name'])
@section('description', $page['meta_description'])
@section('canonical', route('resume'))

@section('content')
  <x-site.header :site="$site" />

  <x-site.page-hero
    short
    :title="$page['title']"
    :image="$page['image']"
    :alt="$page['image_alt']"
    :crumbs="[['label' => 'Home', 'url' => route('home')], ['label' => $page['title']]]"
  />

  <main class="resume-page">
    <section class="resume-card" aria-labelledby="resume-heading">
      <div class="resume-title">
        <span class="resume-title-icon" aria-hidden="true">▤</span>
        <div><h2 id="resume-heading">{{ $page['heading'] }}</h2><p>{{ $page['text'] }}</p></div>
      </div>

      {{-- The browser checks required fields first (no "novalidate"): after a server-side error the chosen file would have to be picked again. --}}
      <form id="resume-form" class="resume-form" method="POST" action="{{ route('resume.send') }}" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="form_token" value="{{ $formToken }}" />
        <div class="hp-field" aria-hidden="true"><label for="resume-website">Website</label><input id="resume-website" type="text" name="website" tabindex="-1" autocomplete="off" /></div>

        <p @class(['resume-sent', 'hidden' => ! $sent]) role="status">{{ $sent ? $page['success'] : '' }}</p>
        @if ($errors->any())
          <p class="resume-error resume-error-summary" role="alert">Please correct the marked fields and choose your resume file again.</p>
        @endif

        <div class="resume-form-grid">
          @foreach ($fields as $field)
            @php
                $name = $field['name'];
                $id = 'resume-'.$name;
                $type = $field['type'] ?? 'text';
                $required = $field['required'] ?? true;
                $error = $errors->first($name);
                $describedBy = trim(($type === 'file' ? $id.'-help ' : '').($error ? $id.'-error' : ''));
            @endphp
            <div @class(['resume-field', 'resume-field-wide' => $type === 'textarea'])>
              <label for="{{ $id }}">{{ $field['label'] }}@if ($required) <b aria-hidden="true">*</b>@endif</label>
              @if ($type === 'select')
                <select id="{{ $id }}" name="{{ $name }}" @required($required) @if ($error) aria-invalid="true" aria-describedby="{{ $describedBy }}" @endif>
                  <option value="">{{ $field['empty'] }}</option>
                  @foreach ($field['options'] as $option)
                    <option value="{{ $option }}" @selected(old($name) === $option)>{{ $option }}</option>
                  @endforeach
                </select>
              @elseif ($type === 'textarea')
                <textarea id="{{ $id }}" name="{{ $name }}" required maxlength="{{ $field['max'] }}" placeholder="Enter {{ $field['label'] }}" @if ($error) aria-invalid="true" aria-describedby="{{ $describedBy }}" @endif>{{ old($name) }}</textarea>
              @elseif ($type === 'file')
                <input id="{{ $id }}" name="{{ $name }}" type="file" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" required data-max-bytes="{{ $maxKilobytes * 1024 }}" data-max-message="Please choose a file of up to {{ $maxKilobytes / 1024 }} MB." aria-describedby="{{ $describedBy }}" @if ($error) aria-invalid="true" @endif />
                <small id="{{ $id }}-help">Accepted file formats: jpg, png, jpeg, pdf (up to {{ $maxKilobytes / 1024 }} MB)</small>
              @else
                <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" required value="{{ old($name) }}" autocomplete="{{ $field['auto'] ?? 'off' }}" @if ($type === 'date') max="{{ now()->subDay()->toDateString() }}" @else maxlength="{{ $field['max'] }}" placeholder="Enter {{ $field['label'] }}" @endif @isset($field['pattern']) inputmode="{{ $field['inputmode'] }}" pattern="{{ $field['pattern'] }}" title="{{ $field['title'] }}" @endisset @if ($error) aria-invalid="true" aria-describedby="{{ $describedBy }}" @endif />
              @endif
              @if ($error)<span id="{{ $id }}-error" class="resume-error">{{ $error }}</span>@endif
            </div>
          @endforeach
        </div>

        <div class="resume-actions">
          <a href="{{ route('home') }}">Back</a>
          <button type="submit">{{ $page['button'] }}</button>
        </div>
      </form>
    </section>
  </main>

  <x-site.footer :site="$site" :form-token="$formToken" />
@endsection
