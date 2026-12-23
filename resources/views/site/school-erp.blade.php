@extends('layouts.site')

@php
  $page = $site['erp_page'];
  $intro = $site['erp_intro'];
  $overview = $site['erp_overview'];
  $parents = $site['erp_parents'];
  $operations = $site['erp_operations'];
  $modules = $site['erp_modules'];
  $ecosystem = $site['erp_ecosystem'];
  $faq = $site['erp_faq'];
@endphp

@section('title', $page['title'].' | '.$site['name'])
@section('description', $page['meta_description'])
@section('canonical', route('school-erp'))

@section('content')
  <x-site.header :site="$site" />

  <x-site.page-hero
    :title="$page['title']"
    :image="$page['image']"
    :alt="$page['image_alt']"
    :crumbs="[['label' => 'Home', 'url' => route('home')], ['label' => $page['title']]]"
    short
  />

  <main class="erp-page">
    <section class="erp-intro">
      <div class="erp-intro-copy">
        <span class="erp-pill">{{ $intro['pill'] }}</span>
        <h2><x-ui.lines :lines="$intro['title']" /></h2>
        <p class="erp-intro-subtitle">{{ $intro['subtitle'] }}</p>
        <p>{{ $intro['text'] }}</p>
        <div class="erp-actions">
          <a class="erp-action" href="{{ $intro['cta']['url'] }}">{{ $intro['cta']['label'] }} <span aria-hidden="true">&nbsp;→</span></a>
          <a class="erp-action secondary" href="{{ $intro['cta_secondary']['url'] }}">{{ $intro['cta_secondary']['label'] }}</a>
        </div>
      </div>
      <x-site.erp-phone />
    </section>

    @if ($visible['erp_stats'] ?? true)
      <section class="erp-stats" aria-label="School ERP highlights">
        @foreach ($site['erp_stats']['items'] as $stat)
          <div class="erp-stat"><span class="erp-stat-icon" aria-hidden="true">{{ $stat['icon'] }}</span><div><strong>{{ $stat['value'] }}</strong><span>{{ $stat['label'] }}</span></div></div>
        @endforeach
      </section>
    @endif

    @if ($visible['erp_overview'] ?? true)
      <section class="erp-section">
        <x-site.erp-heading :eyebrow="$overview['eyebrow']" :title="$overview['title']" />
        <div class="erp-overview">
          <x-site.erp-illustration />
          <div>
            <p>{{ $overview['text'] }}</p>
            <ul class="erp-checks">
              @foreach ($overview['points'] as $point)<li>{{ $point }}</li>@endforeach
            </ul>
          </div>
        </div>
      </section>
    @endif

    @if ($visible['erp_parents'] ?? true)
      <section class="erp-section parent-portal">
        <x-site.erp-heading :eyebrow="$parents['eyebrow']" :title="$parents['title']" />
        <x-site.erp-cards :cards="$parents['cards']" />
      </section>
    @endif

    @if ($visible['erp_operations'] ?? true)
      <section class="erp-section enterprise">
        <x-site.erp-illustration />
        <div>
          <p class="erp-eyebrow">{{ $operations['eyebrow'] }}</p>
          <h2>{{ $operations['title'] }}</h2>
          <div class="enterprise-list">
            @foreach ($operations['items'] as $item)
              <article class="enterprise-item"><span aria-hidden="true">{{ $item['icon'] }}</span><div><h3>{{ $item['title'] }}</h3><p>{{ $item['text'] }}</p></div></article>
            @endforeach
          </div>
        </div>
      </section>
    @endif

    @if ($visible['erp_modules'] ?? true)
      <section class="erp-section modules">
        <x-site.erp-heading :eyebrow="$modules['eyebrow']" :title="$modules['title']" />
        <x-site.erp-cards :cards="$modules['cards']" />
      </section>
    @endif

    @if ($visible['erp_ecosystem'] ?? true)
      <section class="erp-section ecosystem">
        <div>
          <span class="ecosystem-tag">{{ $ecosystem['tag'] }}</span>
          <h2>{{ $ecosystem['title'] }}</h2>
        </div>
        <div class="ecosystem-roles">
          @foreach ($ecosystem['roles'] as $role)
            <div class="ecosystem-role"><span aria-hidden="true">{{ $role['icon'] }}</span><div><b>{{ $role['title'] }}</b><small>{{ $role['text'] }}</small></div></div>
          @endforeach
        </div>
      </section>
    @endif

    @if ($visible['erp_faq'] ?? true)
      <section class="erp-section">
        <x-site.erp-heading :eyebrow="$faq['eyebrow']" :title="$faq['title']" :text="$faq['text']" />
        <div class="faq-list">
          @foreach ($faq['items'] as $item)
            <details{{ $loop->first ? ' open' : '' }}><summary>{{ $item['question'] }}</summary><p>{{ $item['answer'] }}</p></details>
          @endforeach
        </div>
      </section>
    @endif
  </main>

  <x-site.footer :site="$site" :form-token="$formToken" />
@endsection
