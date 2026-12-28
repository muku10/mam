{{--
  Covers every page until its banner has loaded (resources/js/site/loader.js).
  The rest of the page is held back meanwhile, so its lazy images do not compete
  with the banner; not for links to a #section or the Back button, which need the
  full page to scroll to the right place. The script must run before the page is
  drawn. It ends the loader after 10 seconds if the banner never arrives.
  Without JavaScript the class is never set and the page shows as usual.
--}}
<script nonce="{{ Vite::cspNonce() }}">
  (function (root) {
    var visit = performance.getEntriesByType('navigation')[0];
    root.classList.add('is-loading');
    if (!location.hash && !(visit && visit.type === 'back_forward')) root.classList.add('is-held');
    setTimeout(function () { root.classList.remove('is-loading', 'is-held'); }, 10000);
  })(document.documentElement);
</script>
<div class="site-loader" aria-hidden="true">
  <span class="site-loader-ring"></span>
  <img src="{{ asset('images/site/crest.webp') }}" alt="" width="86" height="78" />
</div>
