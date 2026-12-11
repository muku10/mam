@props(['name', 'role', 'photo'])
<article {{ $attributes->merge(['class' => 'border border-black/5 p-7 shadow-md']) }}><img src="{{ asset($photo) }}" alt="{{ $name }}" class="mx-auto size-20 rounded-full object-cover" loading="lazy" /><h3 class="mt-5 font-['Poppins:Medium']">{{ $name }}</h3><p class="mt-1 text-xs text-black/50">{{ $role }}</p></article>
