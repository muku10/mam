{{-- One photo in a category's gallery field. Without a photo: the template for new uploads (see resources/js/admin/gallery.js). --}}
@props(['photo' => null, 'editable' => true])
<li class="gallery-item" data-gallery-item data-id="{{ $photo?->id }}" data-title="{{ $photo?->title }}" data-description="{{ $photo?->description }}" data-alt="{{ $photo?->alt }}" data-visible="{{ ($photo?->is_visible ?? true) ? '1' : '0' }}" data-url="{{ $photo ? \App\Support\SiteImage::url($photo->path) : '' }}" @if ($editable) draggable="true" @endif>
  @if ($editable)
    <button type="button" class="gallery-item-open" data-item-edit aria-label="Edit photo{{ $photo?->title ? ': '.$photo->title : '' }}">
      <img @if ($photo) src="{{ \App\Support\SiteImage::url($photo->thumb_path) }}" @endif alt="" loading="lazy" draggable="false" />
    </button>
    <button type="button" class="gallery-item-remove" data-item-remove aria-label="Remove photo{{ $photo?->title ? ': '.$photo->title : '' }}" title="Remove">×</button>
  @else
    <img src="{{ \App\Support\SiteImage::url($photo->thumb_path) }}" alt="{{ $photo->title }}" loading="lazy" />
  @endif
  <span class="gallery-item-hidden">Hidden</span>
  @if ($editable)
    <input type="text" value="{{ $photo?->title }}" maxlength="120" placeholder="Write a caption…" aria-label="Caption" class="gallery-item-caption" data-item-caption />
    <button type="button" class="gallery-item-more" data-item-edit>Edit text &amp; details</button>
  @else
    <p class="gallery-item-title">{{ $photo->title }}</p>
  @endif
</li>
