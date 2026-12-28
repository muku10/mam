/*
 * Admin panel behaviour. No inline handlers (strict CSP): behaviour is
 * attached through data attributes.
 */

import './gallery';

// Mobile sidebar toggle.
const sidebar = document.querySelector('[data-admin-sidebar]');
document.querySelectorAll('[data-sidebar-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
        const open = sidebar?.classList.toggle('is-open') ?? false;
        button.setAttribute('aria-expanded', String(open));
    });
});

// Confirmation prompt for destructive forms: <form data-confirm="Message">.
document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    });
});

// Copy buttons: <button data-copy-target="#id">.
document.querySelectorAll('[data-copy-target]').forEach((button) => {
    button.addEventListener('click', async () => {
        const target = document.querySelector(button.dataset.copyTarget);
        if (!target) return;
        try {
            await navigator.clipboard.writeText(target.textContent.trim());
            const label = button.textContent;
            button.textContent = 'Copied';
            setTimeout(() => { button.textContent = label; }, 1500);
        } catch {
            // Clipboard unavailable: user can still select the text manually.
        }
    });
});

// Print button for recovery codes.
document.querySelectorAll('[data-print]').forEach((button) => {
    button.addEventListener('click', () => window.print());
});

/*
 * CMS repeaters (Site content forms).
 * <fieldset data-repeater data-placeholder="__INDEX_0__" data-max data-min>
 *   <div data-repeater-items> … <div data-repeater-item> … </div> </div>
 *   <template data-repeater-template> one empty row </template>
 *   <button data-repeater-add>
 * New rows get a unique index in place of the placeholder; nested repeaters
 * keep their own (deeper) placeholder until they are used.
 */
let repeaterCounter = 0;

const directChild = (parent, selector) =>
    Array.from(parent.children).find((child) => child.matches(selector)) ?? null;

const refreshRepeater = (repeater) => {
    const items = directChild(repeater, '[data-repeater-items]');
    if (!items) return;
    const rows = Array.from(items.children).filter((row) => row.matches('[data-repeater-item]'));
    const max = Number(repeater.dataset.max || 50);
    const min = Number(repeater.dataset.min || 0);
    rows.forEach((row, index) => {
        const number = row.querySelector(':scope > div > p > [data-repeater-number]');
        if (number) number.textContent = String(index + 1);
        const remove = row.querySelector(':scope > div > div > [data-repeater-remove]');
        if (remove) remove.disabled = rows.length <= min;
        const up = row.querySelector(':scope > div > div > [data-repeater-up]');
        if (up) up.disabled = index === 0;
        const down = row.querySelector(':scope > div > div > [data-repeater-down]');
        if (down) down.disabled = index === rows.length - 1;
    });
    const add = directChild(repeater, '[data-repeater-add]');
    if (add) add.disabled = rows.length >= max;
};

document.querySelectorAll('[data-repeater]').forEach(refreshRepeater);

document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-repeater-add], [data-repeater-remove], [data-repeater-up], [data-repeater-down]');
    if (!button) return;
    const repeater = button.closest('[data-repeater]');
    if (!repeater) return;
    const items = directChild(repeater, '[data-repeater-items]');

    if (button.matches('[data-repeater-add]')) {
        const template = directChild(repeater, 'template[data-repeater-template]');
        if (!template || !items) return;
        repeaterCounter += 1;
        const index = `n${Date.now().toString(36)}${repeaterCounter}`;
        const html = template.innerHTML.replaceAll(repeater.dataset.placeholder, index);
        const holder = document.createElement('div');
        holder.innerHTML = html;
        const row = holder.firstElementChild;
        items.appendChild(row);
        row.querySelectorAll('[data-repeater]').forEach(refreshRepeater);
        row.querySelector('input:not([type=hidden]), textarea, select')?.focus();
    } else {
        const row = button.closest('[data-repeater-item]');
        if (!row) return;
        if (button.matches('[data-repeater-remove]')) {
            row.remove();
        } else if (button.matches('[data-repeater-up]') && row.previousElementSibling) {
            row.parentElement.insertBefore(row, row.previousElementSibling);
        } else if (button.matches('[data-repeater-down]') && row.nextElementSibling) {
            row.parentElement.insertBefore(row.nextElementSibling, row);
        }
    }
    refreshRepeater(repeater);
});

// Image fields: local preview of an upload, or a pick from the library.
const showImagePreview = (field, src) => {
    const preview = field?.querySelector('[data-image-preview]');
    if (!preview) return;
    const img = document.createElement('img');
    img.alt = '';
    img.className = 'h-24 w-36 rounded-lg border border-slate-200 bg-slate-50 object-cover';
    img.dataset.imagePreview = '';
    img.src = src;
    preview.replaceWith(img);
};

document.addEventListener('change', (event) => {
    const input = event.target;
    if (!input.matches?.('[data-image-input]') || !input.files?.[0]) return;
    const field = input.closest('[data-image-field]');
    showImagePreview(field, URL.createObjectURL(input.files[0]));
    field?.querySelector('[data-media-chosen]')?.classList.add('hidden');
});

/*
 * Image library (components/admin/media-library.blade.php): a native
 * <dialog>. "Choose from library" remembers which field opened it; picking
 * sets that field's hidden value, clears its file input and updates the
 * preview. Nothing is saved until the form is submitted.
 */
const mediaDialog = document.querySelector('[data-media-dialog]');
if (mediaDialog) {
    let mediaTarget = null;
    const filter = mediaDialog.querySelector('[data-media-filter]');
    const items = [...mediaDialog.querySelectorAll('[data-media-pick]')];

    const applyFilter = () => {
        const query = (filter?.value || '').trim().toLowerCase();
        let shown = 0;
        items.forEach((item) => {
            const match = !query || item.dataset.mediaName.includes(query);
            item.hidden = !match;
            if (match) shown++;
        });
        mediaDialog.querySelectorAll('[data-media-group]').forEach((group) => {
            group.hidden = !group.querySelector('[data-media-pick]:not([hidden])');
        });
        mediaDialog.querySelector('[data-media-empty]')?.classList.toggle('hidden', shown > 0);
    };
    filter?.addEventListener('input', applyFilter);

    document.addEventListener('click', (event) => {
        const open = event.target.closest?.('[data-media-open]');
        if (open) {
            mediaTarget = open.closest('[data-image-field]');
            const current = mediaTarget?.querySelector('[data-image-value]')?.value;
            items.forEach((item) => item.classList.toggle('is-current', item.dataset.mediaPick === current));
            if (filter) filter.value = '';
            applyFilter();
            mediaDialog.showModal();
            filter?.focus();
            return;
        }

        const pick = event.target.closest?.('[data-media-pick]');
        if (pick && mediaTarget) {
            const value = mediaTarget.querySelector('[data-image-value]');
            if (value) value.value = pick.dataset.mediaPick;
            const file = mediaTarget.querySelector('[data-image-input]');
            if (file) file.value = '';
            showImagePreview(mediaTarget, pick.dataset.mediaSrc);
            const chosen = mediaTarget.querySelector('[data-media-chosen]');
            if (chosen) {
                chosen.textContent = `Selected: ${pick.dataset.mediaName}`;
                chosen.classList.remove('hidden');
            }
            mediaDialog.close();
            mediaTarget.querySelector('[data-media-open]')?.focus();
            return;
        }

        if (event.target.closest?.('[data-media-close]') || event.target === mediaDialog) {
            mediaDialog.close();
        }
    });
}

/*
 * Toast notifications (components/ui/toasts.blade.php).
 * Auto-dismiss after data-toast-duration ms; hovering or focusing pauses the
 * timer (the progress bar pauses with it via CSS); the × button closes it.
 */
document.querySelectorAll('[data-toast]').forEach((toast) => {
    const duration = Number(toast.dataset.toastDuration || 5000);
    toast.style.setProperty('--toast-duration', `${duration}ms`);
    let remaining = duration;
    let startedAt = Date.now();
    let timer = null;

    const dismiss = () => {
        clearTimeout(timer);
        toast.classList.add('is-leaving');
        toast.addEventListener('animationend', () => toast.remove(), { once: true });
        setTimeout(() => toast.remove(), 400); // fallback if animations are off
    };
    const start = () => {
        startedAt = Date.now();
        timer = setTimeout(dismiss, remaining);
    };
    const pause = () => {
        clearTimeout(timer);
        remaining -= Date.now() - startedAt;
    };

    toast.addEventListener('mouseenter', pause);
    toast.addEventListener('mouseleave', start);
    toast.addEventListener('focusin', pause);
    toast.addEventListener('focusout', start);
    toast.querySelector('[data-toast-close]')?.addEventListener('click', dismiss);
    toast.addEventListener('keydown', (event) => { if (event.key === 'Escape') dismiss(); });
    start();
});

// Media page: filter tiles by file name; hide groups with no match.
const mediaPageFilter = document.querySelector('[data-media-page-filter]');
if (mediaPageFilter) {
    const groups = [...document.querySelectorAll('[data-media-page-group]')];
    const empty = document.querySelector('[data-media-page-empty]');
    mediaPageFilter.addEventListener('input', () => {
        const term = mediaPageFilter.value.trim().toLowerCase();
        let total = 0;
        groups.forEach((group) => {
            let shown = 0;
            group.querySelectorAll('[data-media-tile]').forEach((tile) => {
                const match = !term || tile.dataset.mediaName.includes(term);
                tile.hidden = !match;
                if (match) shown++;
            });
            group.hidden = term !== '' && shown === 0;
            total += shown;
        });
        empty?.classList.toggle('hidden', !(term && total === 0));
    });
}
