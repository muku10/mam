{{-- "Choose existing" picker of the Gallery screen: pick several photos already on the site (see resources/js/admin/gallery.js). --}}
@props(['library'])
<dialog data-picker aria-labelledby="picker-title" class="media-dialog w-[min(960px,calc(100vw-2rem))] rounded-2xl border border-slate-200 bg-white p-0 text-slate-900 shadow-2xl">
  <div class="flex max-h-[85vh] flex-col">
    <header class="flex flex-wrap items-center gap-3 border-b border-slate-100 px-5 py-4">
      <h2 id="picker-title" class="flex-1 text-base font-semibold">Choose existing photos</h2>
      <label class="sr-only" for="picker-search">Search photos</label>
      <input id="picker-search" type="search" placeholder="Search by name or caption…" autocomplete="off" data-picker-search
        class="w-60 rounded-lg border border-slate-300 px-3 py-1.5 text-sm focus:border-navy focus:outline-none focus:ring-2 focus:ring-navy/20" />
      <button type="button" data-picker-close class="rounded-lg px-2 py-1 text-xl leading-none text-slate-500 hover:bg-slate-100 hover:text-slate-900" aria-label="Close">×</button>
    </header>
    <div class="space-y-6 overflow-y-auto px-5 py-5">
      @foreach ($library as $heading => $photos)
        <section data-picker-group>
          <h3 class="mb-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ $heading }} <span class="font-normal normal-case tracking-normal text-slate-400">({{ count($photos) }})</span></h3>
          <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5">
            @foreach ($photos as $photo)
              <button type="button" aria-pressed="false" data-picker-item data-path="{{ $photo['path'] }}" data-name="{{ $photo['name'] }}"
                class="picker-item relative overflow-hidden rounded-xl border border-slate-200 bg-slate-50 text-left transition hover:border-navy">
                <img src="{{ \App\Support\SiteImage::url($photo['thumb']) }}" alt="" loading="lazy" class="h-28 w-full object-cover" />
                <span class="block truncate border-t border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-600">{{ $photo['name'] }}</span>
                <span class="picker-order" aria-hidden="true" data-picker-order></span>
              </button>
            @endforeach
          </div>
        </section>
      @endforeach
      <p class="text-sm text-slate-500" data-picker-empty hidden>No photos match your search.</p>
    </div>
    <footer class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-5 py-3">
      <p class="text-xs text-slate-500">The gallery gets its own copy, so removing it later does not affect the original.</p>
      <x-ui.button type="button" data-picker-add disabled>Add photos</x-ui.button>
    </footer>
  </div>
</dialog>
