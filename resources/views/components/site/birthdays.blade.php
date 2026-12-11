@props(['birthdays'])
<section class="py-20 text-center md:py-24">
  <x-ui.section-heading :eyebrow="$birthdays['eyebrow']" :title="$birthdays['title']" :subtitle="$birthdays['text']" title-class="text-navy" subtitle-class="mx-auto mt-4 max-w-2xl text-black/55" />
  <div class="container-page mt-12 grid gap-5 sm:grid-cols-2 lg:max-w-5xl lg:grid-cols-4">
    @foreach ($birthdays['people'] as $person)
      <x-site.person-card :name="$person['name']" :role="$person['role']" :photo="$person['photo']" />
    @endforeach
  </div>
</section>
