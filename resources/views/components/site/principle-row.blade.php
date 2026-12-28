@props(['title', 'text', 'icon' => 'images/site/icon-check.svg'])
<div {{ $attributes->merge(['class' => 'principle-row flex gap-4 py-5']) }}><img src="{{ \App\Support\SiteImage::url($icon) }}" alt="" class="size-6" /><div><h3 class="font-['Poppins:Medium']">{{ $title }}</h3><p class="mt-2 text-sm text-white/50">{{ $text }}</p></div></div>
