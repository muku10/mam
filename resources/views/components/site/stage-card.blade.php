{{-- One academic stage. The border/padding classes vary by position and are passed in via class. --}}
@props(['number', 'title', 'text', 'url' => '#', 'linkLabel' => 'Learn more'])
<article {{ $attributes }}><p class="font-['Poppins:Medium'] text-[#a37e39]">{{ $number }}</p><h3 class="mt-5 font-['Poppins:Medium'] text-lg text-[#44394f]">{{ $title }}</h3><p class="mt-4 text-sm leading-relaxed text-[#44394fb3]">{{ $text }}</p><a href="{{ $url }}" class="arrow mt-8 inline-block font-['Poppins:Medium'] text-sm">{{ $linkLabel }}</a></article>
