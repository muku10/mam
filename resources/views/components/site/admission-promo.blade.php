{{-- "Now open for registration" strip with a drawn student. The button jumps to the form on the same page. --}}
@props(['kicker', 'title', 'text', 'button', 'href'])
<div {{ $attributes->class(['admission-promo']) }}>
  <div class="promo-student" aria-hidden="true">
    <svg viewBox="0 0 170 150" role="presentation">
      <path d="M25 150c3-37 24-55 59-55s56 18 61 55" fill="#22a9b5" />
      <path d="M64 94h39l9 56H57z" fill="#f7fbff" />
      <path d="M80 99h10l9 24-14 16-14-16z" fill="#d7193f" />
      <path d="M54 43c0-25 16-39 37-39 22 0 36 15 36 40v26H54z" fill="#1e2432" />
      <ellipse cx="92" cy="58" rx="35" ry="40" fill="#c77d52" />
      <path d="M57 47c2-29 17-44 37-44 18 0 32 10 36 35-12-5-21-13-27-23-8 13-25 22-46 24z" fill="#1e2432" />
      <path d="M60 53c0-4 3-7 7-7h20c5 0 8 3 8 7v9c0 5-3 8-8 8H67c-4 0-7-3-7-8zm34 0c0-4 3-7 8-7h18c5 0 8 3 8 7v9c0 5-3 8-8 8h-18c-5 0-8-3-8-8z" fill="none" stroke="#142b4c" stroke-width="4" />
      <path d="M93 56h4" stroke="#142b4c" stroke-width="4" />
      <circle cx="77" cy="57" r="2.5" fill="#17243a" /><circle cx="111" cy="57" r="2.5" fill="#17243a" />
      <path d="M82 77q10 8 20 0" fill="none" stroke="#8f3c35" stroke-width="3" stroke-linecap="round" />
      <path d="M38 129h86v15H38z" fill="#d7193f" /><path d="M31 143h101v7H31z" fill="#10284a" />
    </svg>
  </div>
  <div class="promo-copy"><p>{{ $kicker }}</p><h2><x-ui.lines :lines="$title" /></h2></div>
  <div class="promo-action"><span>{{ $text }}</span><a href="{{ $href }}">{{ $button }}</a></div>
  <div class="promo-globe" aria-hidden="true">🌍<span>📚</span></div>
</div>
