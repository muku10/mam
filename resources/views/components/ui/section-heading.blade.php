{{--
  Eyebrow + section title + optional intro text, exactly as in the design.
  Renders no wrapper so each section keeps its original structure.
--}}
@props(['eyebrow' => null, 'title' => [], 'subtitle' => null, 'titleClass' => '', 'subtitleClass' => ''])
@if ($eyebrow)<p class="eyebrow">{{ $eyebrow }}</p>@endif<h2 class="{{ trim('section-title mt-2 '.$titleClass) }}"><x-ui.lines :lines="$title" /></h2>@if ($subtitle)
<p class="{{ $subtitleClass }}">{{ $subtitle }}</p>@endif
