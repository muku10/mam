{{-- items: [['label' => 'Admin users', 'url' => route(...)], ['label' => 'Edit']] --}}
@props(['items' => []])
<nav aria-label="Breadcrumb" {{ $attributes->merge(['class' => 'mb-4 text-sm text-slate-500']) }}>
  <ol class="flex flex-wrap items-center gap-1.5">
    <li><a href="{{ route('admin.dashboard') }}" class="hover:text-navy">Dashboard</a></li>
    @foreach ($items as $item)
      <li aria-hidden="true">/</li>
      <li>
        @if (! empty($item['url']) && ! $loop->last)
          <a href="{{ $item['url'] }}" class="hover:text-navy">{{ $item['label'] }}</a>
        @else
          <span class="text-slate-700" aria-current="page">{{ $item['label'] }}</span>
        @endif
      </li>
    @endforeach
  </ol>
</nav>
