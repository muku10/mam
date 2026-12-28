/*
 * Gallery page: category filter, "Show more" and the lightbox. Without
 * JavaScript the filters are normal links and a photo opens on its own.
 */
const PAGE_SIZE = 24;
const SWIPE_DISTANCE = 50;

const gallery = document.querySelector('[data-gallery]');
const lightbox = document.querySelector('[data-lightbox]');

if (gallery) {
    const sections = [...gallery.querySelectorAll('[data-gallery-section]')];
    const tiles = [...gallery.querySelectorAll('[data-gallery-tile]')];
    const filters = [...gallery.querySelectorAll('[data-gallery-filter]')];
    const more = gallery.querySelector('[data-gallery-more]');
    const status = gallery.querySelector('[data-gallery-status]');
    let category = filters.find((filter) => filter.hasAttribute('aria-current'))?.dataset.galleryFilter ?? '';
    let limit = PAGE_SIZE;

    const matching = () => tiles.filter((tile) => !category || tile.closest('[data-gallery-section]').dataset.gallerySection === category);

    const render = (animate) => {
        const matches = matching();
        const shown = new Set(matches.slice(0, limit));
        const wasHidden = new Set(tiles.filter((tile) => tile.hidden || tile.closest('[data-gallery-section]').hidden));
        tiles.forEach((tile) => {
            const appears = animate && shown.has(tile) && wasHidden.has(tile);
            tile.hidden = !shown.has(tile);
            tile.classList.toggle('is-entering', appears);
        });
        sections.forEach((section) => { section.hidden = !section.querySelector('[data-gallery-tile]:not([hidden])'); });
        more.hidden = matches.length <= limit;
        return shown.size;
    };

    filters.forEach((filter) => {
        filter.addEventListener('click', (event) => {
            // Leave "open in new tab" to the browser.
            if (event.metaKey || event.ctrlKey || event.shiftKey) return;
            event.preventDefault();
            category = filter.dataset.galleryFilter;
            limit = PAGE_SIZE;
            filters.forEach((other) => other.removeAttribute('aria-current'));
            filter.setAttribute('aria-current', 'true');
            render(true);
            const total = matching().length;
            status.textContent = `${total} ${total === 1 ? 'photo' : 'photos'}`;
            window.history.replaceState(null, '', filter.href);
        });
    });

    more.querySelector('button').addEventListener('click', () => {
        const firstNew = matching()[limit];
        limit += PAGE_SIZE;
        render(true);
        firstNew?.querySelector('a').focus({ preventScroll: true });
    });

    render(false);

    if (lightbox?.showModal) {
        const find = (name) => lightbox.querySelector(`[data-lightbox-${name}]`);
        const stage = find('stage');
        const image = find('image');
        const error = find('error');
        const previous = find('prev');
        const next = find('next');
        let links = [];
        let index = 0;

        const show = (position) => {
            index = (position + links.length) % links.length;
            const link = links[index];
            stage.classList.add('is-loading');
            error.hidden = true;
            image.src = link.href;
            image.alt = link.querySelector('img').alt;
            find('counter').textContent = `${index + 1} / ${links.length}`;
            find('category').textContent = link.dataset.categoryName;
            find('title').textContent = link.dataset.title;
            find('description').textContent = link.dataset.description;
            if (image.complete && image.naturalWidth) stage.classList.remove('is-loading');
            // Fetch the neighbours so the next step is instant.
            [index + 1, index - 1].forEach((near) => {
                new Image().src = links[(near + links.length) % links.length].href;
            });
        };

        image.addEventListener('load', () => stage.classList.remove('is-loading'));
        image.addEventListener('error', () => {
            stage.classList.remove('is-loading');
            error.hidden = false;
        });

        gallery.addEventListener('click', (event) => {
            const link = event.target.closest('[data-gallery-open]');
            if (!link || event.metaKey || event.ctrlKey || event.shiftKey) return;
            event.preventDefault();
            // Every photo of the current filter, including those behind "Show more".
            links = matching().map((tile) => tile.querySelector('[data-gallery-open]'));
            previous.hidden = next.hidden = links.length < 2;
            lightbox.showModal();
            show(links.indexOf(link));
        });

        previous.addEventListener('click', () => show(index - 1));
        next.addEventListener('click', () => show(index + 1));
        find('close').addEventListener('click', () => lightbox.close());
        lightbox.addEventListener('click', (event) => {
            if (event.target === lightbox || event.target === stage) lightbox.close();
        });
        lightbox.addEventListener('keydown', (event) => {
            if (event.key === 'ArrowLeft') show(index - 1);
            if (event.key === 'ArrowRight') show(index + 1);
        });
        // Return to the photo last viewed, revealing it if it was behind "Show more".
        lightbox.addEventListener('close', () => {
            if (index >= limit) {
                limit = Math.ceil((index + 1) / PAGE_SIZE) * PAGE_SIZE;
                render(false);
            }
            links[index]?.focus();
        });

        let touchStart = null;
        stage.addEventListener('touchstart', (event) => {
            touchStart = event.touches.length === 1 ? event.touches[0] : null;
        }, { passive: true });
        stage.addEventListener('touchend', (event) => {
            if (!touchStart) return;
            const x = event.changedTouches[0].clientX - touchStart.clientX;
            const y = event.changedTouches[0].clientY - touchStart.clientY;
            touchStart = null;
            if (Math.abs(x) > SWIPE_DISTANCE && Math.abs(x) > Math.abs(y)) show(index + (x < 0 ? 1 : -1));
        });
    }
}
