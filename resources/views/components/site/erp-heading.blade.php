{{-- Centred section heading on the School ERP page: small label, title lines, optional intro text. --}}
@props(['eyebrow', 'title', 'text' => null])
<div class="erp-section-heading">
  <p class="erp-eyebrow">{{ $eyebrow }}</p>
  <h2><x-ui.lines :lines="$title" /></h2>
  @if ($text)<p class="faq-intro">{{ $text }}</p>@endif
</div>
