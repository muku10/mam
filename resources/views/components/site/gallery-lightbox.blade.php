{{-- Full-screen photo viewer for the Gallery page (native <dialog>, driven by resources/js/site/gallery.js). --}}
<dialog class="lightbox" aria-label="Photo viewer" data-lightbox>
  <div class="lightbox-bar">
    <p class="lightbox-counter" data-lightbox-counter></p>
    <button type="button" class="lightbox-button" aria-label="Close" data-lightbox-close>
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" /></svg>
    </button>
  </div>
  <div class="lightbox-stage" data-lightbox-stage>
    <span class="lightbox-spinner" aria-hidden="true"></span>
    <img alt="" data-lightbox-image />
    <p class="lightbox-error" data-lightbox-error hidden>This photo could not be loaded.</p>
  </div>
  <button type="button" class="lightbox-button lightbox-prev" aria-label="Previous photo" data-lightbox-prev>
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l-7 7 7 7" /></svg>
  </button>
  <button type="button" class="lightbox-button lightbox-next" aria-label="Next photo" data-lightbox-next>
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 5l7 7-7 7" /></svg>
  </button>
  <div class="lightbox-caption" aria-live="polite">
    <span class="lightbox-category" data-lightbox-category></span>
    <span class="lightbox-title" data-lightbox-title></span>
    <span class="lightbox-description" data-lightbox-description></span>
  </div>
</dialog>
