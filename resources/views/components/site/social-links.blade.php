{{-- Social icons. tone: dark (top bar) | light (footer). --}}
@props(['links' => [], 'tone' => 'dark', 'iconClass' => 'size-3.5'])
@foreach ($links as $link)<a href="{{ $link['url'] }}"><img src="{{ asset('images/site/social-'.$link['icon'].'-'.$tone.'.svg') }}" alt="{{ $link['label'] }}" class="{{ $iconClass }}" /></a>@endforeach
