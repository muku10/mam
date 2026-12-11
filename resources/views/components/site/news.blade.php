@props(['news'])
<section id="news" class="bg-[#f2f2f2] py-16 md:py-24">
  <div class="container-page grid gap-12 xl:grid-cols-[330px_1fr]">
    <div><x-ui.section-heading :eyebrow="$news['eyebrow']" :title="$news['title']" :subtitle="$news['text']" subtitle-class="mt-5 text-black/60" /><x-ui.button variant="gold" :href="$news['cta']['url']" class="mt-8">{{ $news['cta']['label'] }}</x-ui.button></div>
    <div class="grid gap-5 md:grid-cols-3">
      @foreach ($news['items'] as $item)
        <x-site.news-card :icon="$item['icon']" :category="$item['category']" :title="$item['title']" :date="$item['date']" :url="$item['url']" :class="'reveal reveal-delay-'.min($loop->iteration, 5)" />
      @endforeach
    </div>
  </div>
</section>
