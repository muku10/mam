@props(['history'])
<section {{ $attributes->merge(['class' => 'history']) }}>
  <h2>{{ $history['title'] }}</h2>
  @foreach ($history['paragraphs'] as $paragraph)
    <p><x-ui.rich-text :text="$paragraph" /></p>
  @endforeach
  <img class="wide-photo" src="{{ \App\Support\SiteImage::url($history['image']) }}" alt="{{ $history['image_alt'] }}" loading="lazy" />
</section>
