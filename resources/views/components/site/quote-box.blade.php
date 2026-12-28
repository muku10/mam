{{-- Cream quote box with a quote-mark icon (Visionary Leader, Principal-style pages). --}}
@props(['quote', 'icon' => 'images/site/icon-quote.svg'])
<blockquote {{ $attributes->merge(['class' => 'quote-box']) }}>
  <img src="{{ \App\Support\SiteImage::url($icon) }}" alt="" />
  <span>{{ $quote }}</span>
</blockquote>
