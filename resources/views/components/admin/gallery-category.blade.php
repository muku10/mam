{{-- One repeater row on the Gallery screen: category name + gallery field. Without a category: the template for "Add category". --}}
@props(['category' => null, 'editable' => true])
<section class="rounded-xl border border-slate-200 bg-white shadow-sm" data-gallery-category data-id="{{ $category?->id }}">
  <header class="flex flex-wrap items-center gap-3 border-b border-slate-100 px-4 py-3">
    @if ($editable)
      <span class="cursor-grab select-none px-1 text-lg leading-none text-slate-400" draggable="true" data-category-handle title="Drag to reorder" aria-hidden="true">⠿</span>
      <label class="min-w-48 flex-1">
        <span class="sr-only">Category name</span>
        <input type="text" value="{{ $category?->name }}" maxlength="60" placeholder="Category name, e.g. Annual Day" data-category-name
          class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium focus:border-navy focus:outline-none focus:ring-2 focus:ring-navy/20" />
      </label>
    @else
      <h2 class="flex-1 font-semibold text-slate-900">{{ $category->name }}</h2>
    @endif
    <span class="text-xs text-slate-500" data-category-count>{{ $category?->photos->count() ?? 0 }} photos</span>
    @if ($editable)
      <div class="flex items-center gap-1">
        <x-ui.button type="button" variant="ghost" size="sm" data-category-up aria-label="Move category up">↑</x-ui.button>
        <x-ui.button type="button" variant="ghost" size="sm" data-category-down aria-label="Move category down">↓</x-ui.button>
        <x-ui.button type="button" variant="ghost" size="sm" data-category-remove class="text-red-600 hover:bg-red-50">Remove</x-ui.button>
      </div>
    @endif
  </header>
  <div class="p-4" data-category-drop>
    <ul class="gallery-items" data-gallery-items>
      @foreach ($category?->photos ?? [] as $photo)
        <x-admin.gallery-item :photo="$photo" :editable="$editable" />
      @endforeach
    </ul>
    <p class="gallery-items-empty">{{ $editable ? 'No photos yet. Add some, or drop them here.' : 'No photos yet.' }}</p>
    @if ($editable)
      <div class="mt-4 flex flex-wrap items-center gap-3">
        <input type="file" multiple accept="image/jpeg,image/png,image/webp" class="hidden" data-gallery-files />
        <x-ui.button type="button" variant="secondary" size="sm" data-gallery-add>+ Upload photos</x-ui.button>
        <x-ui.button type="button" variant="secondary" size="sm" data-gallery-choose>Choose existing</x-ui.button>
        <span class="text-xs text-slate-500">JPG, PNG or WebP, up to {{ \Illuminate\Support\Number::fileSize(\App\Services\Cms\GalleryImageStore::maxKilobytes() * 1024) }} each</span>
        <p class="text-sm text-slate-600" role="status" data-gallery-progress></p>
      </div>
      <ul class="mt-2 space-y-1 text-sm text-red-600" role="alert" data-category-errors></ul>
    @endif
  </div>
</section>
