{{--
  Navy card with an icon, gold heading and text ("A Pray for all" on the
  Leader page; "The Curriculum" on School Objectives with size="lg").
  heading: h2 | h3 (pick what fits the page outline).
--}}
@props(['title', 'text', 'icon', 'size' => 'md', 'heading' => 'h3'])
@php $tag = in_array($heading, ['h2', 'h3'], true) ? $heading : 'h3'; @endphp
<div {{ $attributes->class(['icon-callout', 'icon-callout-lg' => $size === 'lg']) }}>
  <img src="{{ \App\Support\SiteImage::url($icon) }}" alt="" />
  <div>
    <{{ $tag }}>{{ $title }}</{{ $tag }}>
    <p>{{ $text }}</p>
  </div>
</div>
