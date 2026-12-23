{{-- One table value: a link when url is set (text "View" if there is no value), plain text, or a dash when empty. about: what a "View" link opens, for screen readers. --}}
@props(['value' => '', 'url' => '', 'about' => ''])
@php $isWeb = preg_match('#^(https?:)?/#i', (string) $url) === 1; @endphp
@if ($url && $url !== '#')
<a href="{{ $url }}"@if ($isWeb) target="_blank" rel="noopener noreferrer"@endif>{{ $value ?: 'View' }}@if (! $value)<span class="sr-only"> {{ $about }}</span>@endif @if ($isWeb)<span class="sr-only"> (opens in a new tab)</span>@endif</a>
@else
{{ $value ?: '—' }}
@endif
