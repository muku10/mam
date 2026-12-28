{{-- One photo on the Gallery page. The link opens the large photo; JavaScript opens it in the lightbox instead. --}}
@props(['photo'])
<li class="gallery-tile gallery-tile-{{ $photo->shape }}" data-gallery-tile>
  <a href="{{ \App\Support\SiteImage::url($photo->path) }}" data-gallery-open data-title="{{ $photo->title }}" data-description="{{ $photo->description }}" data-category-name="{{ $photo->category->name }}">
    <img src="{{ \App\Support\SiteImage::url($photo->thumb_path) }}" alt="{{ $photo->alt_text }}" width="{{ $photo->width }}" height="{{ $photo->height }}" loading="lazy" decoding="async" />
    <span class="gallery-tile-zoom" aria-hidden="true">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7" /></svg>
    </span>
    <span class="gallery-tile-copy" aria-hidden="true">
      <span class="gallery-tile-category">{{ $photo->category->name }}</span>
      @if ($photo->title)<span class="gallery-tile-title">{{ $photo->title }}</span>@endif
    </span>
  </a>
</li>
