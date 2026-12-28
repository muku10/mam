{{--
  Portrait on the left, heading and text on the right (Our Inspiration, and
  reusable for Visionary Leader / Principal-style pages).
  profile: ['title', 'paragraphs' => [...], 'image', 'image_alt']
--}}
@props(['profile'])
<div {{ $attributes->merge(['class' => 'feature-row']) }}>
  <img class="portrait" src="{{ \App\Support\SiteImage::url($profile['image']) }}" alt="{{ $profile['image_alt'] }}" loading="lazy" />
  <article>
    <h2>{{ $profile['title'] }}</h2>
    @foreach ($profile['paragraphs'] as $paragraph)
      <p><x-ui.rich-text :text="$paragraph" /></p>
    @endforeach
  </article>
</div>
