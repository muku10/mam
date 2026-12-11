{{--
  Newsletter form. Posts to the server with CSRF token, honeypot ("website")
  and an encrypted time-trap token. Status/errors render in #formMessage.
--}}
@props(['newsletter', 'formToken'])
@php
    $status = session('newsletter_status');
    $error = $errors->first('email');
@endphp
<form id="subscribeForm" method="POST" action="{{ route('newsletter.subscribe') }}" class="mt-6 flex rounded-lg bg-[#103462] p-1" novalidate>
  @csrf
  <input type="hidden" name="form_token" value="{{ $formToken }}" />
  <div class="hp-field" aria-hidden="true"><label for="website">Website</label><input id="website" type="text" name="website" tabindex="-1" autocomplete="off" /></div>
  <label for="email" class="sr-only">{{ $newsletter['placeholder'] }}</label><input id="email" name="email" type="email" required maxlength="254" autocomplete="email" value="{{ old('email') }}" placeholder="{{ $newsletter['placeholder'] }}" @if ($error) aria-invalid="true" aria-describedby="formMessage" @endif class="min-w-0 flex-1 bg-transparent px-4 text-sm placeholder:text-white/50" /><button class="rounded-md bg-white px-5 py-3 text-sm text-navy">{{ $newsletter['button'] }}</button>
</form>
<p id="formMessage" @class(['mt-3 text-sm text-gold-light', 'hidden' => ! $status && ! $error]) role="status">{{ $error ?: $status }}</p>
