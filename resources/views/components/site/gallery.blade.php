@props(['gallery'])
<section class="bg-[#e9f0f9] py-20 md:py-24">
  <div class="container-page">
    <div class="flex flex-col justify-between gap-7 md:flex-row md:items-end"><div><x-ui.section-heading :eyebrow="$gallery['eyebrow']" :title="$gallery['title']" :subtitle="$gallery['text']" title-class="text-navy" subtitle-class="mt-4 max-w-3xl text-navy/60" /></div><x-ui.button variant="gold" :href="$gallery['cta']['url']" class="self-start md:self-auto">{{ $gallery['cta']['label'] }}</x-ui.button></div>
    <div class="mt-12 grid grid-cols-2 gap-3 lg:grid-cols-4">
      @foreach ($gallery['images'] as $image)
        <img src="{{ \App\Support\SiteImage::url($image['src']) }}" alt="{{ $image['alt'] }}" class="gallery-image h-[270px] w-full object-cover md:h-[470px]" loading="lazy" />
      @endforeach
    </div>
  </div>
</section>
