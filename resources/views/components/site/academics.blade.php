@props(['academics'])
@php
    // Grid border/padding per position, exactly as in the design.
    $positions = [
        'border-b border-[#9e7d354d] py-9 md:border-r xl:border-b-0 xl:pr-10',
        'border-b border-[#9e7d354d] py-9 md:pl-10 xl:border-b-0 xl:border-r xl:pr-10',
        'border-b border-[#9e7d354d] py-9 md:border-b-0 md:border-r xl:pl-10 xl:pr-10',
        'py-9 md:pl-10',
    ];
@endphp
<section id="academics" class="bg-cream py-16 md:py-24">
  <div class="container-page">
    <div class="flex flex-col justify-between gap-6 md:flex-row md:items-end">
      <div><x-ui.section-heading :eyebrow="$academics['eyebrow']" :title="$academics['title']" :subtitle="$academics['text']" subtitle-class="mt-4 max-w-3xl text-black/65" /></div>
      <x-ui.button variant="gold" :href="$academics['cta']['url']" class="self-start md:self-auto">{{ $academics['cta']['label'] }}</x-ui.button>
    </div>
    <div class="reveal mt-14 grid border-y border-[#9e7d354d] md:grid-cols-2 xl:grid-cols-4">
      @foreach ($academics['stages'] as $stage)
        <x-site.stage-card :number="$stage['number']" :title="$stage['title']" :text="$stage['text']" :url="$stage['url']" :class="$positions[$loop->index % 4]" />
      @endforeach
    </div>
  </div>
</section>
