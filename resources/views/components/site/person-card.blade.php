{{--
  Photo card with a name and one short line (Alumni; reusable for staff,
  toppers, …). Use inside <ul class="people-grid">. Static: no hover effect.
--}}
@props(['photo', 'name', 'text' => ''])
<li {{ $attributes->merge(['class' => 'person-card']) }}>
  <img src="{{ \App\Support\SiteImage::url($photo) }}" alt="{{ $name }}" loading="lazy" decoding="async" />
  <div class="person-card-copy">
    <h2>{{ $name }}</h2>
    @if ($text !== '')
      <p>{{ $text }}</p>
    @endif
  </div>
</li>
