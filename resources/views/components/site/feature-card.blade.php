{{-- Gold highlight card with heading, paragraphs and a faded decorative icon (inner pages). --}}
@props(['title', 'paragraphs' => [], 'icon' => null])
<section {{ $attributes->merge(['class' => 'education-card']) }}>
  <div>
    <h2>{{ $title }}</h2>
    @foreach ($paragraphs as $paragraph)
      <p><x-ui.rich-text :text="$paragraph" /></p>
    @endforeach
  </div>
  @if ($icon)
    <img src="{{ \App\Support\SiteImage::url($icon) }}" alt="" />
  @endif
</section>
