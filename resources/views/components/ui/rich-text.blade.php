{{-- Escaped text with **bold** support (see App\Support\RichText: escaped, then purified). --}}
@props(['text'])
{!! \App\Support\RichText::inline((string) $text) !!}
