@extends('layouts.site')

@php
    $page = $site['contact_page'];
    $contact = $site['contact'];
    $sent = session('contact_status') === true;
    $fields = [
        ['name' => 'first_name', 'label' => 'First Name', 'type' => 'text', 'max' => 60, 'auto' => 'given-name'],
        ['name' => 'last_name', 'label' => 'Last Name', 'type' => 'text', 'max' => 60, 'auto' => 'family-name'],
        ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'max' => 254, 'auto' => 'email'],
        ['name' => 'subject', 'label' => 'Subject', 'type' => 'text', 'max' => 150, 'auto' => 'off'],
    ];
@endphp

@section('title', $page['title'].' | '.$site['name'])
@section('description', $page['meta_description'])
@section('canonical', route('contact'))

@section('content')
  <x-site.header :site="$site" />

  <x-site.page-hero
    :title="$page['title']"
    :image="$page['image']"
    :alt="$page['image_alt']"
    :crumbs="[['label' => 'Home', 'url' => route('home')], ['label' => $page['title']]]"
  />

  <main class="inner-content contact-page">
    <section aria-labelledby="contact-heading">
      <p class="contact-kicker">{{ $page['kicker'] }}</p>
      <h2 id="contact-heading">{{ $page['heading'] }}</h2>

      <form id="contact-form" class="contact-form" method="POST" action="{{ route('contact.send') }}" novalidate>
        @csrf
        <input type="hidden" name="form_token" value="{{ $formToken }}" />
        <div class="hp-field" aria-hidden="true"><label for="contact-website">Website</label><input id="contact-website" type="text" name="website" tabindex="-1" autocomplete="off" /></div>

        @foreach ($fields as $field)
          @php $error = $errors->first($field['name']); @endphp
          <label for="contact-{{ $field['name'] }}">{{ $field['label'] }}
            <input id="contact-{{ $field['name'] }}" name="{{ $field['name'] }}" type="{{ $field['type'] }}" required maxlength="{{ $field['max'] }}" autocomplete="{{ $field['auto'] }}" value="{{ old($field['name']) }}" placeholder="Type here" @if ($error) aria-invalid="true" aria-describedby="contact-{{ $field['name'] }}-error" @endif />
            @if ($error)<span id="contact-{{ $field['name'] }}-error" class="contact-error">{{ $error }}</span>@endif
          </label>
        @endforeach

        @php $error = $errors->first('message'); @endphp
        <label for="contact-message" class="full">Message
          <textarea id="contact-message" name="message" required minlength="10" maxlength="5000" placeholder="Type here" @if ($error) aria-invalid="true" aria-describedby="contact-message-error" @endif>{{ old('message') }}</textarea>
          @if ($error)<span id="contact-message-error" class="contact-error">{{ $error }}</span>@endif
        </label>

        <x-site.recaptcha class="full" />
        <button type="submit">{{ $page['button'] }}</button>
        <p @class(['contact-sent', 'hidden' => ! $sent]) role="status">{{ $sent ? $page['success'] : '' }}</p>
      </form>
    </section>

    <aside class="contact-details" aria-label="Contact details">
      <div><img src="{{ asset('images/site/icon-phone.svg') }}" alt="" /><p><b>Call</b><a href="{{ $page['phone_href'] }}">{{ $page['phone_display'] }}</a></p></div>
      <div><img src="{{ asset('images/site/icon-mail.svg') }}" alt="" /><p><b>Mail</b><a href="mailto:{{ $contact['email'] }}">{{ $contact['email'] }}</a></p></div>
      <div><img src="{{ asset('images/site/icon-location.svg') }}" alt="" /><p><b>Address</b><span>{{ $contact['address'] }}</span></p></div>
    </aside>

    <div class="contact-map">
      {{-- The address is built here from plain text, so the admin can never embed another site. Lazy: Google loads only near the map. --}}
      @if (filled($page['map_place'] ?? null))
        <div class="contact-map-frame"><iframe src="https://www.google.com/maps?{{ http_build_query(['q' => $page['map_place'], 'output' => 'embed']) }}" title="Map showing {{ $site['name'] }}" loading="lazy" allowfullscreen></iframe></div>
      @endif
      <img src="{{ asset('images/site/icon-location.svg') }}" alt="" />
      <p><b>{{ $site['name'] }}</b><span>{{ $contact['address'] }}</span></p>
      <a href="{{ $page['map_url'] }}" class="gold-button" target="_blank" rel="noopener noreferrer">Open in Google Maps<span class="sr-only"> (opens in a new tab)</span></a>
    </div>
  </main>

  <x-site.footer :site="$site" :form-token="$formToken" />
@endsection
