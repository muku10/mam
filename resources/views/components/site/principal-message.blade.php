{{--
  Principal's message: photo beside a gold panel. Used full-width on the
  homepage and, with card=true, as a rounded card on /principal-message
  with its own content (principal_page_message).
--}}
@props(['principal', 'card' => false])
<section {{ $attributes->class(['grid', 'lg:grid-cols-[45%_55%]' => ! $card, 'principal-card' => $card]) }}>
  <div @class(['image-reveal' => ! $card])><img src="{{ \App\Support\SiteImage::url($principal['image']) }}" alt="{{ $principal['image_alt'] }}" class="h-full min-h-[500px] w-full object-cover" @unless ($card) loading="lazy" @endunless /></div>
  <div class="bg-gradient-to-br from-[#cda64e] to-[#aa7a0d] px-7 py-16 text-white md:px-16 lg:py-20">
    <p class="text-sm">{{ $principal['kicker'] }}</p><h2 class="mt-4 text-[38px] leading-[1.05] md:text-[56px]"><x-ui.lines :lines="$principal['title']" /></h2>
    <div class="mt-8 max-w-3xl space-y-5 text-sm leading-7 text-white/85 md:text-base">
      @foreach ($principal['paragraphs'] as $paragraph)
        <p><x-ui.rich-text :text="$paragraph" /></p>
      @endforeach
    </div>
  </div>
</section>
