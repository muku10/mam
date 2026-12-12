/*
 * Public site behaviour, moved verbatim from the design's inline <script>.
 * Change: the newsletter form now submits to the server (CSRF-protected),
 * so the client-side "fake success" handler was removed.
 */
const menuButton = document.getElementById('menuButton');
const mobileMenu = document.getElementById('mobileMenu');
const siteHeader = document.getElementById('siteHeader');
const schoolMenu = document.querySelector('.school-menu-home');
const schoolMenuButton = document.getElementById('schoolMenuButton');

if (siteHeader) {
    const updateHeader = () => {
        siteHeader.classList.toggle('is-scrolled', window.scrollY > 12);
    };
    updateHeader();
    window.addEventListener('scroll', updateHeader, { passive: true });
}

if (schoolMenu && schoolMenuButton) {
    schoolMenuButton.addEventListener('click', () => {
        const isOpen = schoolMenu.classList.toggle('open');
        schoolMenuButton.setAttribute('aria-expanded', String(isOpen));
    });
    document.addEventListener('click', (event) => {
        if (!schoolMenu.contains(event.target)) {
            schoolMenu.classList.remove('open');
            schoolMenuButton.setAttribute('aria-expanded', 'false');
        }
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            schoolMenu.classList.remove('open');
            schoolMenuButton.setAttribute('aria-expanded', 'false');
        }
    });
}

if (menuButton && mobileMenu) {
    const closeMenu = () => {
        mobileMenu.classList.add('hidden');
        menuButton.setAttribute('aria-expanded', 'false');
        menuButton.setAttribute('aria-label', 'Open navigation');
        menuButton.querySelector('span').textContent = '≡';
    };
    menuButton.addEventListener('click', () => {
        const isOpen = !mobileMenu.classList.toggle('hidden');
        menuButton.setAttribute('aria-expanded', String(isOpen));
        menuButton.setAttribute('aria-label', isOpen ? 'Close navigation' : 'Open navigation');
        menuButton.querySelector('span').textContent = isOpen ? '×' : '≡';
    });
    mobileMenu.querySelectorAll('a').forEach((link) => link.addEventListener('click', closeMenu));
}

document.querySelectorAll('main > section:not(:first-child), footer').forEach((section) => section.classList.add('reveal'));
// Homepage cards only: inner pages use <article> for plain text columns,
// which must not lift or cast a shadow on hover.
document.querySelectorAll('article').forEach((card, index) => {
    if (card.closest('.inner-content, .doc-page')) return;
    card.classList.add('interactive-card');
    if (!card.classList.contains('reveal')) card.classList.add('reveal');
    // CSSOM assignment (not a style attribute), permitted by the strict CSP.
    card.style.transitionDelay = `${Math.min(index % 4, 3) * 90}ms`;
});

const revealItems = document.querySelectorAll('.reveal');
if ('IntersectionObserver' in window) {
    const revealObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            entry.target.classList.add('is-visible');
            observer.unobserve(entry.target);
        });
    }, { threshold: 0.12, rootMargin: '0px 0px -40px' });
    revealItems.forEach((item) => revealObserver.observe(item));
} else {
    revealItems.forEach((item) => item.classList.add('is-visible'));
}

// File inputs: refuse an oversized file before uploading it (the server checks again).
document.querySelectorAll('input[type="file"][data-max-bytes]').forEach((input) => {
    input.addEventListener('change', () => {
        const file = input.files[0];
        const tooLarge = file !== undefined && file.size > Number(input.dataset.maxBytes);
        input.setCustomValidity(tooLarge ? input.dataset.maxMessage : '');
        if (tooLarge) input.reportValidity();
    });
});
