@props(['site', 'formToken'])
@php
    $footer = $site['footer'];
    $contact = $site['contact'];
@endphp
<footer id="footer" class="bg-navy py-16 text-white">
  <div class="container-page grid gap-12 md:grid-cols-2 xl:grid-cols-4">
    @foreach ($footer['columns'] as $column)
      <div><h3 class="font-['Poppins:SemiBold'] text-lg">{{ $column['title'] }}</h3><div class="mt-5 grid gap-3 text-sm text-white/60"><x-site.nav-links :links="$column['links']" /></div></div>
    @endforeach
    <div><h3 class="font-['Poppins:SemiBold'] text-lg">{{ $footer['contacts_title'] }}</h3><div class="mt-5 grid gap-3 text-sm leading-relaxed text-white/60"><p>Email: {{ $contact['email'] }}</p><p>Phone: {{ $contact['phone_display'] }}</p><p>Address: {{ $contact['address'] }}</p></div></div>
    <div><h3 class="font-['Poppins:SemiBold'] text-lg">{{ $footer['newsletter']['title'] }}</h3><p class="mt-5 text-sm leading-relaxed text-white/60">{{ $footer['newsletter']['text'] }}</p><x-site.newsletter-form :newsletter="$footer['newsletter']" :form-token="$formToken" /></div>
  </div>
  <div class="container-page mt-12 flex flex-col items-center justify-between gap-6 border-t border-white/15 pt-8 text-sm md:flex-row">
    <p>{{ $footer['copyright'] }}</p>
    <div class="flex gap-7"><x-site.social-links :links="$site['social']['links']" tone="light" icon-class="size-5" /></div>
    <p>{{ $footer['region'] }}</p>
  </div>
</footer>
