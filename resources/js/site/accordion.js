/*
 * Smooth opening and closing of <details data-accordion> (Fee Structure, Book
 * List). Without JavaScript, or with reduced motion, <details> simply toggles.
 */
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

document.querySelectorAll('[data-accordion]').forEach((details) => {
    const panel = details.querySelector('[data-accordion-panel]');
    let animation = null;

    details.querySelector('summary').addEventListener('click', (event) => {
        if (reducedMotion.matches || !panel.animate) return;
        event.preventDefault();

        const opening = !details.open || details.classList.contains('is-closing');
        // A click during the animation turns it round from where it is.
        const from = details.open ? panel.offsetHeight : 0;
        animation?.cancel();
        details.open = true;
        details.classList.toggle('is-closing', !opening);
        const full = panel.scrollHeight;
        const to = opening ? full : 0;

        animation = panel.animate(
            { height: [`${from}px`, `${to}px`], opacity: [full ? from / full : 1, opening ? 1 : 0] },
            { duration: Math.min(450, 260 + full / 6), easing: 'cubic-bezier(.4, 0, .2, 1)' },
        );
        animation.onfinish = () => {
            animation = null;
            details.open = opening;
            details.classList.remove('is-closing');
        };
    });
});
