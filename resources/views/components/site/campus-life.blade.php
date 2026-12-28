@props(['campus'])
<section id="campus" class="bg-deep py-16 text-white md:py-24">
  <div class="container-page grid gap-12 lg:grid-cols-2 lg:items-center">
    <div class="max-w-[680px]">
      <x-ui.section-heading :eyebrow="$campus['eyebrow']" :title="$campus['title']" :subtitle="$campus['text']" subtitle-class="mt-5 leading-relaxed text-white/60" />
      <div class="mt-10 divide-y divide-white/20">
        @foreach ($campus['principles'] as $principle)
          <x-site.principle-row :title="$principle['title']" :text="$principle['text']" />
        @endforeach
      </div>
      <x-ui.button variant="gold" :href="$campus['cta']['url']" class="mt-7 text-black">{{ $campus['cta']['label'] }}</x-ui.button>
    </div>
    <div class="image-reveal rounded-[20px]"><img src="{{ \App\Support\SiteImage::url($campus['image']) }}" alt="{{ $campus['image_alt'] }}" class="h-[480px] w-full rounded-[20px] object-cover lg:h-[625px]" loading="lazy" /></div>
  </div>
</section>
