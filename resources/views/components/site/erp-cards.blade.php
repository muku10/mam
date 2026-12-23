{{-- Grid of small feature cards. cards: [['icon' => emoji, 'title' => …, 'text' => …]] --}}
@props(['cards'])
<div class="erp-cards">
  @foreach ($cards as $card)
    <article class="erp-card"><span class="erp-card-icon" aria-hidden="true">{{ $card['icon'] }}</span><div><h3>{{ $card['title'] }}</h3><p>{{ $card['text'] }}</p></div></article>
  @endforeach
</div>
