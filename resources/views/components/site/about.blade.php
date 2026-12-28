@props(['about'])
<section id="about" class="container-page reveal grid gap-10 py-16 sm:py-20 lg:grid-cols-2 lg:items-center lg:py-28">
  <div class="image-reveal rounded-[20px]"><img src="{{ \App\Support\SiteImage::url($about['image']) }}" alt="{{ $about['image_alt'] }}" class="h-[360px] w-full rounded-[20px] object-cover md:h-[560px]" loading="lazy" /></div>
  <div class="lg:pl-10">
    <h2 class="section-title">{{ $about['title_prefix'] }} <span class="font-['Poppins:SemiBold'] text-[#9b7628]"><x-ui.lines :lines="$about['title_highlight']" /></span><br />{{ $about['title_suffix'] }}</h2>
    <p class="mt-7 font-['Poppins:Medium'] text-lg leading-relaxed">{{ $about['lead'] }}</p>
    <p class="mt-5 text-[16px] leading-relaxed text-black/70">{{ $about['text'] }}</p>
    <x-ui.button variant="gold" :href="$about['cta']['url']" class="mt-8">{{ $about['cta']['label'] }}</x-ui.button>
  </div>
</section>
