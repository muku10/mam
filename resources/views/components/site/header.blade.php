@props(['site'])
@php
    $topbar = $site['topbar'];
    $nav = $site['navigation'];
    $contact = $site['contact'];
    // The top bar is hidden on phones, so its real pages (not "#" placeholders) join the mobile menu.
    $mobileLinks = array_filter([...$topbar['links'], ['label' => 'School ERP', 'url' => $topbar['erp_url']]], fn (array $link): bool => ! str_starts_with($link['url'], '#'));
@endphp
<header id="siteHeader" class="site-header relative z-50 bg-white">
  <div class="border-b border-black/10">
    <div class="container-page flex h-11 items-center justify-between text-[11px] lg:text-[13px]">
      <p class="flex items-center gap-2"><img src="{{ asset('images/site/icon-location.svg') }}" alt="" class="h-4 w-3" /> {{ $topbar['tagline'] }}</p>
      <nav class="desktop-only flex items-center gap-7">
        <x-site.nav-links :links="$topbar['links']" />
      </nav>
      <div class="desktop-only hidden items-center gap-3 xl:flex">
        <x-site.social-links :links="$site['social']['links']" tone="dark" icon-class="size-3.5" />
      </div>
      <div class="desktop-only flex items-center gap-6">
        <a class="flex gap-1.5" href="{{ $contact['phone_href'] }}"><img src="{{ asset('images/site/icon-phone.svg') }}" alt="" class="size-4" />{{ $contact['phone_topbar'] }}</a>
        <a class="flex gap-1.5" href="{{ $contact['whatsapp_url'] }}"><img src="{{ asset('images/site/icon-whatsapp.svg') }}" alt="" class="size-4" />WhatsApp</a>
        <a class="flex gap-1.5" href="{{ $topbar['erp_url'] }}">School ERP <img src="{{ asset('images/site/icon-external.svg') }}" alt="" class="size-3" /></a>
      </div>
    </div>
  </div>
  <div class="header-main container-page flex h-20 items-center justify-between">
    <a href="{{ route('home') }}" class="flex items-center gap-3 font-['Poppins:SemiBold'] text-sm text-navy md:text-base">
      <img src="{{ asset('images/site/crest.webp') }}" alt="MAM School crest" class="h-16 w-auto" />
      <span class="hidden sm:block">Max Arthur Macauliffe<br />Public School</span>
    </a>
    <nav class="desktop-only flex items-center gap-8 text-[15px] xl:gap-11">
      <div class="school-menu-home"><button type="button" id="schoolMenuButton" aria-expanded="false" aria-controls="schoolMenuList">School<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9.5 6 6 6-6" /></svg></button><div class="school-dropdown-home" id="schoolMenuList"><x-site.nav-links :links="$nav['school_menu']" /></div></div><x-site.nav-links :links="$nav['main']" />
    </nav>
    <x-ui.button variant="gold" :href="$nav['cta']['url']" class="desktop-only text-white">{{ $nav['cta']['label'] }}</x-ui.button>
    <button id="menuButton" class="flex size-11 items-center justify-center rounded-full border border-black/15 lg:hidden" aria-label="Open navigation" aria-expanded="false">
      <span class="text-2xl leading-none">≡</span>
    </button>
  </div>
  <nav id="mobileMenu" class="hidden border-t border-black/10 bg-white px-5 py-5 lg:hidden">
    <div class="mx-auto grid max-w-xl gap-4 text-center"><a href="{{ route('home') }}">Homepage</a><x-site.nav-links :links="$nav['school_menu']" /><x-site.nav-links :links="$mobileLinks" /><x-ui.button variant="gold" :href="$nav['mobile_cta']['url']">{{ $nav['mobile_cta']['label'] }}</x-ui.button></div>
  </nav>
</header>
