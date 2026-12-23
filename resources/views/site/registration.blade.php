@extends('layouts.site')

@php
    use App\Models\Registration;

    $page = $site['registration_page'];
    $sent = session('registration_status') === true;
    $reference = session('registration_reference');
    $maxKilobytes = \App\Http\Requests\Site\RegistrationRequest::MAX_FILE_KILOBYTES;
    $limit = ($maxKilobytes / 1024).' MB';
    $mobile = ['type' => 'tel', 'max' => 10, 'attrs' => ['inputmode' => 'numeric', 'pattern' => '[0-9]{10}', 'title' => '10-digit phone number']];
    $marks = ['type' => 'number', 'required' => false];
    // In the design's order: two columns.
    $fields = [
        ['name' => 'full_name', 'label' => 'Full Name', 'max' => 120],
        ['name' => 'gender', 'label' => 'Gender', 'type' => 'select', 'options' => Registration::GENDERS, 'empty' => 'Select Gender'],
        ['name' => 'class', 'label' => 'Class', 'type' => 'select', 'options' => $page['classes'], 'empty' => 'Select Class'],
        ['name' => 'photo', 'label' => 'Browse Image', 'type' => 'file', 'required' => false, 'accept' => '.jpeg,.jpg,.png,image/jpeg,image/png', 'max_kb' => $maxKilobytes, 'help' => "Photo of the student · jpeg, png, jpg (max {$limit})"],
        ['name' => 'date_of_birth', 'label' => 'DOB', 'type' => 'date', 'required' => false, 'attrs' => ['max' => now()->subDay()->toDateString()]],
        ['name' => 'aadhaar_number', 'label' => 'Aadhaar Number', 'required' => false, 'max' => 14, 'attrs' => ['inputmode' => 'numeric', 'pattern' => '[0-9]{4} ?[0-9]{4} ?[0-9]{4}', 'title' => '12-digit Aadhaar number']],
        ['name' => 'category', 'label' => 'Category', 'type' => 'select', 'required' => false, 'options' => Registration::CATEGORIES, 'empty' => 'Select Category'],
        ['name' => 'religion', 'label' => 'Religion', 'type' => 'select', 'required' => false, 'options' => Registration::RELIGIONS, 'empty' => 'Select Religion'],
        ['name' => 'previous_school', 'label' => 'Previous School', 'required' => false, 'max' => 160],
        // The last class cannot be a previous one.
        ['name' => 'previous_class', 'label' => 'Previous Qualification', 'type' => 'select', 'required' => false, 'options' => array_slice($page['classes'], 0, -1), 'empty' => 'Select Class'],
        ['name' => 'leaving_reason', 'label' => 'Reason for Leaving Previous School', 'max' => 255, 'wide' => true],
        ['name' => 'total_marks', 'label' => 'Total Marks', 'attrs' => ['min' => 0, 'max' => 99999, 'step' => '0.01', 'data-marks-total' => '']] + $marks,
        ['name' => 'obtained_marks', 'label' => 'Obtained Marks', 'attrs' => ['min' => 0, 'max' => 99999, 'step' => '0.01', 'data-marks-obtained' => '']] + $marks,
        ['name' => 'percentage', 'label' => 'Percentage (%)', 'placeholder' => 'Percentage', 'help' => 'Auto calculated from marks; you can change it.', 'attrs' => ['min' => 0, 'max' => 100, 'step' => '0.01', 'data-marks-percentage' => '']] + $marks,
        ['name' => 'dmc', 'label' => 'Upload DMC', 'type' => 'file', 'required' => false, 'accept' => '.pdf,.png,.jpg,.jpeg,application/pdf,image/png,image/jpeg', 'max_kb' => $maxKilobytes, 'help' => "Detailed Marks Certificate · pdf, png, jpg (max {$limit})"],
        ['name' => 'father_name', 'label' => 'Father Name', 'max' => 120],
        ['name' => 'mother_name', 'label' => 'Mother Name', 'max' => 120],
        ['name' => 'father_mobile', 'label' => 'Father Mobile', 'placeholder' => 'Enter 10 Digit Father Mobile'] + $mobile,
        ['name' => 'mother_mobile', 'label' => 'Mother Mobile', 'placeholder' => 'Enter 10 Digit Mother Mobile', 'required' => false] + $mobile,
        ['name' => 'father_occupation', 'label' => 'Father Occupation', 'required' => false, 'max' => 120],
        ['name' => 'mother_occupation', 'label' => 'Mother Occupation', 'required' => false, 'max' => 120],
        ['name' => 'father_qualification', 'label' => 'Father Qualification', 'required' => false, 'max' => 120],
        ['name' => 'mother_qualification', 'label' => 'Mother Qualification', 'required' => false, 'max' => 120],
        ['name' => 'family_income', 'label' => 'Family Income', 'required' => false, 'max' => 60],
        ['name' => 'medical_history', 'label' => 'Medical History (if any)', 'placeholder' => 'Medical History', 'required' => false, 'max' => 500],
        ['name' => 'alternate_contact', 'label' => 'Alternate Contact', 'placeholder' => 'Enter 10 Digit Alternate Contact', 'required' => false] + $mobile,
        ['name' => 'address', 'label' => 'Address', 'required' => false, 'max' => 255, 'auto' => 'street-address'],
    ];
    $captchaError = $errors->first('captcha');
@endphp

@section('title', $page['title'].' | '.$site['name'])
@section('description', $page['meta_description'])
@section('canonical', route('registration'))

@section('content')
  <x-site.header :site="$site" />

  <x-site.page-hero
    short
    :title="$page['title']"
    :image="$page['image']"
    :alt="$page['image_alt']"
    :crumbs="[['label' => 'Home', 'url' => route('home')], ['label' => $page['title']]]"
  />

  <main class="registration-page">
    <x-site.admission-promo :kicker="$page['promo_kicker']" :title="$page['promo_title']" :text="$page['promo_text']" :button="$page['promo_button']" href="#registration-form" />
    <h2 class="registration-school-name">{{ $page['school_name'] }}</h2>

    {{-- The browser checks required fields first (no "novalidate"): after a server-side error the chosen files would have to be picked again. --}}
    <form id="registration-form" class="registration-form" method="POST" action="{{ route('registration.send') }}" enctype="multipart/form-data">
      @csrf
      <input type="hidden" name="form_token" value="{{ $formToken }}" />
      <div class="hp-field" aria-hidden="true"><label for="registration-website">Website</label><input id="registration-website" type="text" name="website" tabindex="-1" autocomplete="off" /></div>

      <p @class(['form-sent', 'hidden' => ! $sent]) role="status">@if ($sent){{ $page['success'] }}@if ($reference) Your reference number is <strong>#{{ $reference }}</strong>.@endif @endif</p>
      @if ($errors->any())
        <p class="form-error form-error-summary" role="alert">Please correct the marked fields. If you had chosen a photo or DMC file, choose it again.</p>
      @endif

      <div class="form-grid">
        @foreach ($fields as $field)
          <x-site.form-field prefix="registration" :field="$field + ['placeholder' => $field['label']]" />
        @endforeach

        @if (! app(\App\Services\Security\Recaptcha::class)->enabled())
          <div class="form-field">
            <label for="registration-captcha">Captcha Code <b aria-hidden="true">*</b></label>
            <span class="captcha-control">
              <strong id="registration-captcha-code"><span class="sr-only">Code to enter: </span>{{ $formCode }}</strong>
              <input id="registration-captcha" name="captcha" inputmode="numeric" maxlength="4" pattern="[0-9]{4}" title="The 4-digit code shown" autocomplete="off" placeholder="Enter Code" required aria-describedby="registration-captcha-code{{ $captchaError ? ' registration-captcha-error' : '' }}" @if ($captchaError) aria-invalid="true" @endif />
            </span>
            @if ($captchaError)<span id="registration-captcha-error" class="form-error">{{ $captchaError }}</span>@endif
          </div>
        @endif
      </div>

      <x-site.recaptcha />
      <div class="registration-submit"><button type="submit"><span aria-hidden="true">➤</span> {{ $page['button'] }}</button></div>
    </form>
  </main>

  <x-site.footer :site="$site" :form-token="$formToken" />
@endsection
