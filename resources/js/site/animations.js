/*
 * GSAP animations of the public site: the banner entrance, blocks that appear
 * while scrolling, and a light parallax on the two large photos.
 *
 * Content is only ever hidden from here, so without JavaScript, with reduced
 * motion and in print the page is simply complete. The School menu, accordions
 * and gallery have their own animations.
 */
import { gsap } from 'gsap';
import { SplitText } from 'gsap/SplitText';
import { pageShown } from './loader';

gsap.registerPlugin(SplitText);

/** What appears on scroll, and how. A target inside another target is left to the outer one. */
const REVEALS = {
    words: 'main .section-title, .disclosure-title, .erp-section-heading h2',
    curtain: 'main .image-reveal',
    cards: [
        '#academics article', '#news article', '.principle-row', '.person-card', 'main .gallery-image', '.gallery-tile',
        '.erp-stat', '.erp-card', '.enterprise-item', '.ecosystem-role', '.faq-list details',
        '.disclosure-accordion', 'footer .grid > div:has(> h3)',
    ].join(),
    rise: [
        'main .eyebrow', 'main .section-title ~ *', 'main section:not(:has([data-banner])) .gold-button',
        'main > section > .bg-gradient-to-br > *', '.principal-card',
        '.feature-row > *', '.split-row > *', '.history > *', '.education-card', '.icon-callout',
        '.contact-page > *', '.doc-section', '.doc-page-split > *', '.resume-card', '.registration-page > *',
        '.gallery-filters', '.disclosure-section', '.disclosure-page > .disclosure-note',
        '.erp-intro > *', '.erp-eyebrow', '.faq-intro', '.erp-overview > *', '.enterprise > *', '.ecosystem > *',
    ].join(),
};
const PROPS = 'opacity,transform,clipPath';

/** CSS transitions on the same element would lag behind GSAP: pause them meanwhile. */
const pause = (elements) => elements.forEach((element) => element.classList.add('is-animating'));
const release = (elements) => {
    gsap.set(elements, { clearProps: PROPS });
    elements.forEach((element) => element.classList.remove('is-animating'));
};

/** Runs the callback at once if the photo is there, otherwise when it arrives. */
const whenLoaded = (image, callback) => {
    if (!image || image.complete) {
        callback();
        return;
    }
    image.addEventListener('load', callback, { once: true });
    image.addEventListener('error', callback, { once: true });
};

const animate = () => {
    const splits = new Set();
    const observers = [];
    const touched = new Set();
    const listeners = new AbortController();
    let active = true;

    const hold = (elements) => {
        elements.forEach((element) => touched.add(element));
        pause(elements);
        gsap.set(elements, { opacity: 0 });
    };

    /** Splits a heading only while it moves, so that it stays normal text for screen readers. */
    const words = (heading, options = {}) => {
        const split = SplitText.create(heading, { type: 'words', aria: 'none' });
        splits.add(split);
        gsap.set(heading, { opacity: 1 });
        return gsap.from(split.words, {
            y: 26, opacity: 0, duration: 0.7, ease: 'power3.out', stagger: { amount: Math.min(0.5, split.words.length * 0.06) },
            ...options,
            onComplete: () => {
                split.revert();
                splits.delete(split);
                release([heading]);
            },
        });
    };

    const rise = (elements, y, stagger) => gsap.fromTo(
        elements,
        { opacity: 0, y },
        { opacity: 1, y: 0, duration: 0.8, ease: 'power3.out', stagger, onComplete: () => release(elements) },
    );

    const play = {
        words: (elements) => elements.forEach((heading) => words(heading)),
        rise: (elements) => rise(elements, 28, 0.08),
        cards: (elements) => rise(elements, 40, { amount: Math.min(0.6, elements.length * 0.09) }),
        curtain: (elements) => elements.forEach((frame) => {
            const image = frame.querySelector('img');
            whenLoaded(image, () => {
                if (!active) return;
                pause([image]);
                touched.add(image);
                gsap.set(frame, { opacity: 1 });
                gsap.timeline({ defaults: { duration: 1.1, ease: 'power3.inOut' }, onComplete: () => release([frame, image]) })
                    .fromTo(frame, { clipPath: 'inset(100% 0% 0% 0%)' }, { clipPath: 'inset(0% 0% 0% 0%)' })
                    .fromTo(image, { scale: 1.18 }, { scale: 1, ease: 'power2.out', duration: 1.4 }, 0);
            });
        }),
    };

    /*
     * Moves a photo inside its frame while scrolling. Not GSAP's ScrollTrigger: it
     * re-measures the page during load, which sometimes cancels the browser's own
     * scroll to a #section.
     */
    const parallax = (image, from, to, progress) => {
        const tween = gsap.fromTo(image, from, { ...to, ease: 'none', paused: true });
        const update = () => tween.progress(gsap.utils.clamp(0, 1, progress(image.parentElement.getBoundingClientRect())));
        update();
        window.addEventListener('scroll', update, { passive: true, signal: listeners.signal });
        window.addEventListener('resize', update, { signal: listeners.signal });
    };

    // Banner
    const banner = document.querySelector('[data-banner]');
    if (banner) {
        const copy = document.querySelector('.hero-content, .page-hero-copy');
        const heading = copy.querySelector('h1');
        const others = [...copy.children].filter((element) => element !== heading);
        hold([heading, ...others]);
        pause([banner]);
        touched.add(banner);

        gsap.timeline()
            .fromTo(banner, { scale: 1.1 }, { scale: 1, duration: 1.8, ease: 'power2.out' }, 0)
            .fromTo(others, { opacity: 0, y: 24 }, { opacity: 1, y: 0, duration: 0.8, ease: 'power3.out', stagger: 0.12, onComplete: () => release(others) }, 0.15)
            .add(words(heading), 0.25);

        parallax(banner, { yPercent: 0 }, { yPercent: 12 }, (frame) => -frame.top / frame.height);
    }

    const backdrop = document.querySelector('#admission > img');
    if (backdrop) {
        touched.add(backdrop);
        parallax(backdrop, { scale: 1.2, yPercent: -8 }, { yPercent: 8 }, (frame) => (window.innerHeight - frame.top) / (window.innerHeight + frame.height));
    }

    // Blocks that appear on scroll. The IntersectionObserver stays right when
    // accordions, filters or late photos move the page.
    const all = new Set(Object.values(REVEALS).flatMap((selector) => [...document.querySelectorAll(selector)]));
    const claimed = new Set();
    const isInsideAnother = (element) => {
        for (let parent = element.parentElement; parent; parent = parent.parentElement) {
            if (all.has(parent)) return true;
        }
        return false;
    };

    Object.entries(REVEALS).forEach(([kind, selector]) => {
        const targets = [...document.querySelectorAll(selector)].filter((element) => !claimed.has(element) && !isInsideAnother(element));
        targets.forEach((element) => claimed.add(element));
        if (!targets.length) return;
        hold(targets);

        const observer = new IntersectionObserver((entries) => {
            const visible = entries.filter((entry) => entry.isIntersecting).map((entry) => entry.target);
            if (!visible.length) return;
            visible.forEach((element) => observer.unobserve(element));
            play[kind](visible);
        }, { rootMargin: '0px 0px -8%' });
        targets.forEach((element) => observer.observe(element));
        observers.push(observer);
    });

    return () => {
        active = false;
        listeners.abort();
        observers.forEach((observer) => observer.disconnect());
        gsap.killTweensOf([...touched, ...[...splits].flatMap((split) => split.words)]);
        splits.forEach((split) => split.revert());
        release([...touched]);
    };
};

pageShown.then((inTime) => {
    // Too late: the visitor is already reading, so do not hide anything again.
    if (!inTime || !('IntersectionObserver' in window)) return;

    const media = gsap.matchMedia();
    media.add('(prefers-reduced-motion: no-preference)', animate);
    // Printing includes what has not been scrolled to yet.
    window.addEventListener('beforeprint', () => media.revert(), { once: true });
});
