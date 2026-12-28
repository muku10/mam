{{--
  Image library picker (one per edit page). Opened by the "Choose from
  library" button of any CMS image field; picking an image sets that field's
  hidden value. Paths come from SiteImageStore::library() and always pass
  SiteImagePath, so the server re-validates whatever is submitted.
--}}
@props(['library'])
@php
  $groups = array_filter([
      'Uploaded photos in use' => $library['uploads'],
      'Site photos' => $library['photos'],
      'Icons & graphics' => $library['icons'],
  ]);
@endphp
<dialog data-media-dialog aria-labelledby="media-dialog-title" class="media-dialog w-[min(960px,calc(100vw-2rem))] rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-2xl">
  <div class="flex max-h-[85vh] flex-col">
    <header class="flex flex-wrap items-center gap-3 border-b border-slate-100 px-5 py-4">
      <h2 id="media-dialog-title" class="flex-1 text-base font-semibold">Choose an image</h2>
      <label class="sr-only" for="media-filter">Search images</label>
      <input id="media-filter" type="search" placeholder="Search by file name…" autocomplete="off" data-media-filter
        class="w-56 rounded-lg border border-slate-300 px-3 py-1.5 text-sm focus:border-navy focus:outline-none focus:ring-2 focus:ring-navy/20" />
      <button type="button" data-media-close class="rounded-lg px-2 py-1 text-xl leading-none text-slate-500 hover:bg-slate-100 hover:text-slate-900" aria-label="Close">×</button>
    </header>
    <div class="space-y-6 overflow-y-auto px-5 py-5">
      @forelse ($groups as $heading => $paths)
        <section data-media-group>
          <h3 class="mb-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ $heading }} <span class="font-normal normal-case tracking-normal text-slate-400">({{ count($paths) }})</span></h3>
          <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5">
            @foreach ($paths as $path)
              <button type="button" data-media-pick="{{ $path }}" data-media-src="{{ \App\Support\SiteImage::url($path) }}" data-media-name="{{ strtolower(basename($path)) }}"
                class="media-item group overflow-hidden rounded-xl border border-slate-200 bg-slate-50 text-left transition hover:border-navy focus-visible:border-navy">
                <img src="{{ \App\Support\SiteImage::url($path) }}" alt="" loading="lazy" @class(['h-24 w-full', 'object-cover' => ! str_ends_with($path, '.svg'), 'object-contain p-4' => str_ends_with($path, '.svg')]) />
                <span class="block truncate border-t border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-600">{{ basename($path) }}</span>
              </button>
            @endforeach
          </div>
        </section>
      @empty
        <p class="text-sm text-slate-500">No images yet. Upload one with the file field instead.</p>
      @endforelse
      <p class="hidden text-sm text-slate-500" data-media-empty>No images match your search.</p>
    </div>
    <footer class="border-t border-slate-100 px-5 py-3 text-xs text-slate-500">
      Pick a photo already on the site to reuse it, or upload a new one with the file field. The choice is saved when you press <strong>Save changes</strong>. Uploads no page uses any more are deleted automatically.
    </footer>
  </div>
</dialog>
