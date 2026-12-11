{{-- Renders an array of plain-text lines (escaped) separated by <br />. --}}
@props(['lines' => []])
@foreach ((array) $lines as $line)@if (! $loop->first)<br />@endif{{ $line }}@endforeach
