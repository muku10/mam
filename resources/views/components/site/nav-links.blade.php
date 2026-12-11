{{-- A flat list of navigation links ([label, url]). The link to the current page gets class "active" and aria-current. --}}
@props(['links' => [], 'linkClass' => null])
@php $currentPath = rtrim('/'.trim(request()->path(), '/'), '/'); @endphp
@foreach ($links as $link)
@php $isCurrent = str_starts_with($link['url'], '/') && ! str_starts_with($link['url'], '//') && rtrim($link['url'], '/') === $currentPath; @endphp
<a href="{{ $link['url'] }}"@if ($isCurrent) class="{{ trim($linkClass.' active') }}" aria-current="page"@elseif ($linkClass) class="{{ $linkClass }}"@endif>{{ $link['label'] }}</a>@endforeach
