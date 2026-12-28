@props(['hero'])
<section class="container-page relative min-h-[700px] overflow-hidden rounded-[20px] bg-navy text-white md:min-h-[700px]">
  <img src="{{ \App\Support\SiteImage::url($hero['image']) }}" alt="{{ $hero['image_alt'] }}" class="hero-image absolute inset-0 size-full object-cover object-center" fetchpriority="high" data-banner />
  <div class="absolute inset-0 bg-gradient-to-r from-black/75 via-black/25 to-black/10"></div>
  <div class="hero-content relative z-10 flex min-h-[700px] max-w-[670px] flex-col justify-center px-6 py-16 md:px-16">
    <img src="{{ asset('images/site/crest.webp') }}" alt="{{ $hero['crest_alt'] }}" class="mb-5 h-36 w-auto self-start md:h-[190px]" />
    <h1 class="text-[42px] leading-[1.04] tracking-[-.03em] md:text-[68px]"><x-ui.lines :lines="$hero['title']" /></h1>
    <p class="mt-5 max-w-[610px] text-base leading-relaxed text-white/90 md:text-lg">{{ $hero['text'] }}</p>
    <x-ui.button variant="gold" :href="$hero['cta']['url']" class="mt-7 self-start text-black">{{ $hero['cta']['label'] }}</x-ui.button>
  </div>
</section>
