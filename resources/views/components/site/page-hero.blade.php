{{--
  Banner at the top of inner pages: background photo, breadcrumb and page title.
  crumbs: [['label' => 'Home', 'url' => '/'], ['label' => 'About School']]  (last item = current page)
  short: lower banner without shadow, for text-heavy pages (Admission Rules).
--}}
@props(['title', 'image', 'alt' => '', 'crumbs' => [], 'short' => false])
<section {{ $attributes->class(['page-hero', 'page-hero-short' => $short]) }}>
  <img src="{{ \App\Support\SiteImage::url($image) }}" alt="{{ $alt }}" fetchpriority="high" data-banner />
  <div class="page-hero-shade"></div>
  <div class="page-hero-copy">
    @if ($crumbs)
      <nav class="crumb" aria-label="Breadcrumb">
        @foreach ($crumbs as $crumb)
          @if (! $loop->last && isset($crumb['url']))
            <a href="{{ $crumb['url'] }}">{{ $crumb['label'] }}</a><span aria-hidden="true">›</span>
          @else
            <strong aria-current="page">{{ $crumb['label'] }}</strong>
          @endif
        @endforeach
      </nav>
    @endif
    <h1>{{ $title }}</h1>
  </div>
</section>
