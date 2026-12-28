@extends('layouts.admin')

@section('title', 'Gallery')

@section('breadcrumb')
  <x-admin.breadcrumb :items="[['label' => 'Gallery']]" />
@endsection

@section('content')
  @php
    $editable = (bool) auth('admin')->user()?->can('update', \App\Models\GalleryCategory::class);
    $maxBytes = \App\Services\Cms\GalleryImageStore::maxKilobytes() * 1024;
  @endphp

  <x-admin.page-header title="Gallery" :subtitle="$editable ? 'Create a category, add its photos, write their captions and drag them into order. The Gallery page shows exactly this.' : 'Categories and photos in the order the Gallery page shows them.'">
    <x-slot:actions>
      <x-ui.button variant="secondary" :href="route('admin.content.page', 'gallery_page')">Page texts</x-ui.button>
      <x-ui.button variant="secondary" :href="route('gallery')" target="_blank" rel="noopener">View page ↗</x-ui.button>
    </x-slot:actions>
  </x-admin.page-header>

  <div
    @if ($editable)
      data-gallery-editor
      data-save-url="{{ route('admin.gallery.update') }}"
      data-upload-url="{{ route('admin.gallery.photos.store') }}"
      data-token="{{ csrf_token() }}"
      data-max-bytes="{{ $maxBytes }}"
      data-max-label="{{ \Illuminate\Support\Number::fileSize($maxBytes) }}"
    @endif
  >
    <div class="space-y-5" data-gallery-categories>
      @foreach ($categories as $category)
        <x-admin.gallery-category :category="$category" :editable="$editable" />
      @endforeach
    </div>

    @if ($editable)
      <button type="button" class="mt-5 w-full rounded-xl border-2 border-dashed border-slate-300 px-4 py-5 text-sm font-medium text-slate-600 transition hover:border-gold hover:bg-white hover:text-navy" data-category-add>+ Add category</button>

      <div class="sticky bottom-0 z-10 mt-6 flex flex-wrap items-center justify-end gap-4 border-t border-slate-200 bg-slate-100/95 py-4">
        <p class="text-sm text-slate-600" role="status" data-gallery-state></p>
        <x-ui.button type="button" data-gallery-save>Save gallery</x-ui.button>
      </div>

      <template data-category-template><x-admin.gallery-category /></template>
      <template data-item-template><x-admin.gallery-item /></template>

      <dialog class="media-dialog w-full max-w-3xl rounded-xl bg-white p-0 shadow-xl" aria-labelledby="photo-dialog-title" data-item-dialog>
        <form method="dialog" class="grid md:grid-cols-2">
          <a href="#" target="_blank" rel="noopener" class="flex items-center bg-slate-100" title="Open full size" data-dialog-link><img src="" alt="" class="max-h-[70vh] w-full object-contain" data-dialog-image /></a>
          <div class="space-y-5 p-5">
            <h2 id="photo-dialog-title" class="font-semibold text-slate-900">Photo details</h2>
            <x-ui.form-group label="Caption (optional)" for="photo-title" hint="Shown on the photo and in the full-screen viewer.">
              <x-ui.input name="photo-title" maxlength="120" />
            </x-ui.form-group>
            <x-ui.form-group label="Text (optional)" for="photo-description" hint="A longer text under the caption in the full-screen viewer.">
              <textarea id="photo-description" rows="4" maxlength="1000" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm focus:border-navy focus:outline-none focus:ring-2 focus:ring-navy/20"></textarea>
            </x-ui.form-group>
            <x-ui.form-group label="Alt text (optional)" for="photo-alt" hint="Read aloud to visitors who cannot see the photo. The caption is used when this is empty.">
              <x-ui.input name="photo-alt" maxlength="160" />
            </x-ui.form-group>
            <x-ui.form-group label="Category" for="photo-category">
              <x-ui.select name="photo-category" />
            </x-ui.form-group>
            <div class="flex items-center gap-2">
              <x-ui.button type="button" variant="secondary" size="sm" data-item-earlier>← Earlier</x-ui.button>
              <x-ui.button type="button" variant="secondary" size="sm" data-item-later>Later →</x-ui.button>
              <span class="text-xs text-slate-500" role="status" data-item-position></span>
            </div>
            <label class="flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" id="photo-visible" class="size-4 rounded border-slate-300" /> Visible on the website</label>
            <div class="flex justify-end"><x-ui.button>Done</x-ui.button></div>
          </div>
        </form>
      </dialog>

      <x-admin.gallery-picker :library="$library" />
    @elseif ($categories->isEmpty())
      <x-ui.card><p class="text-sm text-slate-500">No categories yet.</p></x-ui.card>
    @endif
  </div>
@endsection
