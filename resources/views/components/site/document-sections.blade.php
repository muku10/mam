{{--
  Numbered text sections for document-style pages (Admission Rules, …).
  sections: [['title' => 'ACADEMICS', 'text' => [paragraphs], 'list_style' => 'bullets|letters|numbers', 'points' => [items]]]
  Numbers come from the order; each heading gets an anchor id from its title.
  Text uses RichText::inline (escaped, **bold** only, purified).
--}}
@props(['sections'])
@php $listTypes = ['letters' => 'A', 'numbers' => '1']; @endphp
@foreach ($sections as $section)
  @php
    $id = \Illuminate\Support\Str::slug((string) $section['title']) ?: 'section-'.$loop->iteration;
    $style = array_key_exists($section['list_style'] ?? '', $listTypes) ? $section['list_style'] : 'bullets';
    $points = array_values(array_filter((array) ($section['points'] ?? []), 'is_string'));
  @endphp
  <section class="doc-section" aria-labelledby="{{ $id }}">
    <h2 id="{{ $id }}">{{ $loop->iteration }}. {{ $section['title'] }} :</h2>
    @foreach ((array) ($section['text'] ?? []) as $paragraph)
      <p>{!! \App\Support\RichText::inline((string) $paragraph) !!}</p>
    @endforeach
    @if ($points)
      @if ($style === 'bullets')
        <ul class="doc-list doc-list-bullets">
          @foreach ($points as $point)<li>{!! \App\Support\RichText::inline($point) !!}</li>@endforeach
        </ul>
      @else
        <ol class="doc-list doc-list-{{ $style }}" type="{{ $listTypes[$style] }}">
          @foreach ($points as $point)<li>{!! \App\Support\RichText::inline($point) !!}</li>@endforeach
        </ol>
      @endif
    @endif
  </section>
@endforeach
