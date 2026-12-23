{{--
  Google reCAPTCHA checkbox for a public form; draws nothing until the RECAPTCHA_* keys are set.
  The page's route must be listed in Recaptcha::PAGES (CSP) and its Form Request must use ChecksRecaptcha.
--}}
@inject('recaptcha', 'App\Services\Security\Recaptcha')
@if ($recaptcha->enabled())
  @php $error = $errors->first(\App\Services\Security\Recaptcha::FIELD); @endphp
  <div {{ $attributes->class('recaptcha-field') }} data-recaptcha>
    <div class="g-recaptcha" data-sitekey="{{ $recaptcha->siteKey() }}"></div>
    <noscript><p class="form-error">Please turn on JavaScript to send this form, or call the school office.</p></noscript>
    <p @class(['form-error', 'hidden' => ! $error]) role="alert" data-recaptcha-error>{{ $error }}</p>
  </div>
  <script src="https://www.google.com/recaptcha/api.js?hl=en" async defer nonce="{{ Vite::cspNonce() }}"></script>
@endif
