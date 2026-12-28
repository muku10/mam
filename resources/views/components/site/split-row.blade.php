{{--
  Photo beside a text column (Vision & Mission, School Objectives).
  row: ['title', 'highlight'?, 'paragraphs'? => [...], 'points'? => [...], 'image', 'image_alt']
  reverse: photo on the right.  tone: blue | gold (highlight box colour).
  compact: narrower 16:9 photo, vertically centred (objective/syllabus lists).
--}}
@props(['row', 'reverse' => false, 'tone' => 'blue', 'compact' => false])
<section {{ $attributes->class(['split-row', 'reverse' => $reverse, 'split-row-compact' => $compact]) }}>
  <img src="{{ \App\Support\SiteImage::url($row['image']) }}" alt="{{ $row['image_alt'] }}" loading="lazy" />
  <article>
    <h2>{{ $row['title'] }}</h2>
    @if (filled($row['highlight'] ?? null))
      <p @class(['highlight', 'highlight-gold' => $tone === 'gold'])>{{ $row['highlight'] }}</p>
    @endif
    @foreach ($row['paragraphs'] ?? [] as $paragraph)
      <p><x-ui.rich-text :text="$paragraph" /></p>
    @endforeach
    @if (! empty($row['points']))
      <ul class="split-points">
        @foreach ($row['points'] as $point)
          <li>{{ $point }}</li>
        @endforeach
      </ul>
    @endif
  </article>
</section>
