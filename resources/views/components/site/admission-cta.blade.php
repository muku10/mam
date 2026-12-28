@props(['admission'])
<section id="admission" class="relative isolate min-h-[470px] overflow-hidden text-white">
  <img src="{{ \App\Support\SiteImage::url($admission['image']) }}" alt="{{ $admission['image_alt'] }}" class="absolute inset-0 -z-20 size-full object-cover object-center" loading="lazy" /><div class="absolute inset-0 -z-10 bg-black/60"></div>
  <div class="container-page flex min-h-[470px] flex-col items-center justify-center py-20 text-center">
    <h2 class="section-title"><x-ui.lines :lines="$admission['title']" /></h2><p class="mt-5 max-w-2xl text-white/80">{{ $admission['text'] }}</p><x-ui.button variant="gold" :href="$admission['cta']['url']" class="mt-8 text-black">{{ $admission['cta']['label'] }}</x-ui.button>
  </div>
</section>
