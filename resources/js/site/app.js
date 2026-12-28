/*
 * Public site behaviour, moved verbatim from the design's inline <script>.
 * Change: the newsletter form now submits to the server (CSRF-protected),
 * so the client-side "fake success" handler was removed.
 */
import './gallery';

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
    if (card.closest('.inner-content, .doc-page, .erp-page')) return;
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

// Online Registration: fill in the percentage from the marks (the parent can still change it).
const marksTotal = document.querySelector('[data-marks-total]');
const marksObtained = document.querySelector('[data-marks-obtained]');
const marksPercentage = document.querySelector('[data-marks-percentage]');

if (marksTotal && marksObtained && marksPercentage) {
    const updatePercentage = () => {
        const total = Number(marksTotal.value);
        const obtained = Number(marksObtained.value);
        const tooHigh = marksTotal.value !== '' && obtained > total;
        marksObtained.setCustomValidity(tooHigh ? 'Obtained marks cannot be more than total marks.' : '');
        if (total > 0 && marksObtained.value !== '' && !tooHigh) {
            marksPercentage.value = String(Number(((obtained / total) * 100).toFixed(2)));
        }
    };
    marksTotal.addEventListener('input', updatePercentage);
    marksObtained.addEventListener('input', updatePercentage);
}

// reCAPTCHA: ask for the tick before sending, so that chosen files are not lost to a page reload.
document.querySelectorAll('[data-recaptcha]').forEach((field) => {
    const message = field.querySelector('[data-recaptcha-error]');
    field.closest('form').addEventListener('submit', (event) => {
        const answer = field.querySelector('[name="g-recaptcha-response"]');
        if (answer?.value) return;
        event.preventDefault();
        message.textContent = answer
            ? 'Please tick “I’m not a robot”.'
            : 'The “I’m not a robot” check could not load. Please check your connection or ad blocker and reload the page, or call the school office.';
        message.classList.remove('hidden');
        field.scrollIntoView({ block: 'center' });
    });
});
