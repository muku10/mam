/*
 * Gallery screen: a repeater of categories, each with a gallery field.
 * Photos upload as soon as they are chosen; names, order, captions and
 * removals only exist in the page until "Save gallery" sends them all.
 */
const editor = document.querySelector('[data-gallery-editor]');

if (editor) {
    const list = editor.querySelector('[data-gallery-categories]');
    const saveButton = editor.querySelector('[data-gallery-save]');
    const state = editor.querySelector('[data-gallery-state]');
    const dialog = editor.querySelector('[data-item-dialog]');
    const maxBytes = Number(editor.dataset.maxBytes);
    const removedCategories = [];
    const removedPhotos = [];
    let uploads = 0;
    let dirty = false;

    const categories = () => [...list.children];
    const itemsOf = (category) => category.querySelector('[data-gallery-items]');
    const nameOf = (category) => category.querySelector('[data-category-name]').value.trim();
    const fromTemplate = (name) => editor.querySelector(`template[data-${name}-template]`).content.firstElementChild.cloneNode(true);
    const wait = (seconds) => new Promise((resolve) => { setTimeout(resolve, seconds * 1000); });

    const refresh = () => {
        const all = categories();
        all.forEach((category, index) => {
            const count = itemsOf(category).children.length;
            category.querySelector('[data-category-count]').textContent = `${count} ${count === 1 ? 'photo' : 'photos'}`;
            category.querySelector('[data-category-up]').disabled = index === 0;
            category.querySelector('[data-category-down]').disabled = index === all.length - 1;
        });
        saveButton.disabled = uploads > 0;
    };
    const changed = () => {
        dirty = true;
        state.textContent = 'You have unsaved changes.';
        refresh();
    };

    /* Requests: always JSON back; waits when the rate limit is reached. */
    const request = async (url, options) => {
        const response = await fetch(url, {
            ...options,
            redirect: 'error',
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': editor.dataset.token, ...options.headers },
        });
        if (response.status === 429) {
            await wait(Number(response.headers.get('Retry-After')) || 30);
            return request(url, options);
        }
        return { ok: response.ok, status: response.status, data: await response.json().catch(() => ({})) };
    };
    const problem = ({ status, data }) => {
        if (status === 401 || status === 419) return 'You were signed out. Sign in again in another tab, then reload this page.';
        if (status === 403) return 'Your account may not do this.';
        if (status === 413) return 'The file is larger than the server accepts.';
        return Object.values(data.errors ?? {})[0]?.[0] ?? 'Something went wrong. Please try again.';
    };
    const showError = (category, message) => {
        const item = document.createElement('li');
        item.textContent = message;
        category.querySelector('[data-category-errors]').append(item);
    };

    /* Adding photos: each is a file to upload or { path, name } of a photo already on the site. */
    const addPhotos = async (category, photos) => {
        const progress = category.querySelector('[data-gallery-progress]');
        category.querySelector('[data-category-errors]').replaceChildren();
        uploads += 1;
        refresh();
        for (const [index, photo] of photos.entries()) {
            progress.textContent = `Adding ${index + 1} of ${photos.length}…`;
            if (photo.size > maxBytes) {
                showError(category, `${photo.name}: ${(photo.size / 1048576).toFixed(1)} MB is over the ${editor.dataset.maxLabel} limit.`);
                continue;
            }
            const body = new FormData();
            if (photo.path) body.append('existing', photo.path);
            else body.append('photo', photo);
            try {
                const result = await request(editor.dataset.uploadUrl, { method: 'POST', body });
                if (result.ok) {
                    const item = fromTemplate('item');
                    item.dataset.id = result.data.id;
                    item.dataset.url = result.data.url;
                    item.dataset.title = result.data.title;
                    item.dataset.alt = result.data.alt;
                    item.dataset.description = result.data.description;
                    item.querySelector('[data-item-caption]').value = result.data.title;
                    item.querySelector('img').src = result.data.thumb;
                    itemsOf(category).append(item);
                    changed();
                } else {
                    showError(category, `${photo.name}: ${problem(result)}`);
                }
            } catch {
                showError(category, `${photo.name}: The photo could not be sent. Check your connection.`);
            }
        }
        progress.textContent = '';
        uploads -= 1;
        refresh();
    };

    /* "Choose existing" picker: photos are added in the order they are clicked. */
    const picker = editor.querySelector('[data-picker]');
    const pickerItems = [...picker.querySelectorAll('[data-picker-item]')];
    const pickerSearch = picker.querySelector('[data-picker-search]');
    const pickerAdd = picker.querySelector('[data-picker-add]');
    let picked = [];
    let pickerCategory = null;
    const refreshPicker = () => {
        const term = pickerSearch.value.trim().toLowerCase();
        pickerItems.forEach((item) => {
            const position = picked.indexOf(item);
            item.hidden = term !== '' && !item.dataset.name.toLowerCase().includes(term);
            item.setAttribute('aria-pressed', String(position >= 0));
            item.querySelector('[data-picker-order]').textContent = position >= 0 ? String(position + 1) : '';
        });
        picker.querySelectorAll('[data-picker-group]').forEach((group) => {
            group.hidden = !group.querySelector('[data-picker-item]:not([hidden])');
        });
        picker.querySelector('[data-picker-empty]').hidden = pickerItems.some((item) => !item.hidden);
        pickerAdd.disabled = picked.length === 0;
        pickerAdd.textContent = picked.length === 0 ? 'Add photos' : `Add ${picked.length} ${picked.length === 1 ? 'photo' : 'photos'}`;
    };
    pickerSearch.addEventListener('input', refreshPicker);
    picker.addEventListener('click', (event) => {
        const item = event.target.closest('[data-picker-item]');
        if (item) {
            picked = picked.includes(item) ? picked.filter((other) => other !== item) : [...picked, item];
            refreshPicker();
        } else if (event.target.closest('[data-picker-add]')) {
            picker.close();
            addPhotos(pickerCategory, picked.map(({ dataset }) => ({ path: dataset.path, name: dataset.name })));
        } else if (event.target === picker || event.target.closest('[data-picker-close]')) {
            picker.close();
        }
    });

    /* Photo details */
    const field = (name) => dialog.querySelector(`#photo-${name}`);
    let current = null;
    const showPosition = () => {
        const siblings = [...current.parentElement.children];
        const index = siblings.indexOf(current);
        dialog.querySelector('[data-item-position]').textContent = `${index + 1} of ${siblings.length}`;
        dialog.querySelector('[data-item-earlier]').disabled = index === 0;
        dialog.querySelector('[data-item-later]').disabled = index === siblings.length - 1;
    };
    const openDetails = (item) => {
        current = item;
        dialog.querySelector('[data-dialog-image]').src = item.querySelector('img').src;
        dialog.querySelector('[data-dialog-link]').href = item.dataset.url;
        field('title').value = item.dataset.title;
        field('description').value = item.dataset.description;
        field('alt').value = item.dataset.alt;
        field('visible').checked = item.dataset.visible === '1';
        field('category').replaceChildren(...categories().map((category, index) => {
            const here = category.contains(item);
            return new Option(nameOf(category) || `Category ${index + 1}`, String(index), here, here);
        }));
        showPosition();
        dialog.showModal();
    };
    dialog.addEventListener('input', (event) => {
        if (event.target === field('category')) return;
        current.dataset.title = field('title').value.trim();
        current.dataset.description = field('description').value.trim();
        current.dataset.alt = field('alt').value.trim();
        current.dataset.visible = field('visible').checked ? '1' : '0';
        current.querySelector('[data-item-caption]').value = current.dataset.title;
        changed();
    });
    field('category').addEventListener('change', () => {
        itemsOf(categories()[Number(field('category').value)]).append(current);
        showPosition();
        changed();
    });
    dialog.addEventListener('close', () => current?.querySelector('[data-item-edit]').focus());

    /* Buttons */
    editor.addEventListener('click', (event) => {
        const button = event.target.closest('button');
        if (event.target === dialog) dialog.close();
        if (!button) return;
        const category = button.closest('[data-gallery-category]');
        const item = button.closest('[data-gallery-item]');

        if (button.matches('[data-category-add]')) {
            const added = fromTemplate('category');
            list.append(added);
            added.querySelector('[data-category-name]').focus();
            changed();
        } else if (button.matches('[data-gallery-add]')) {
            category.querySelector('[data-gallery-files]').click();
        } else if (button.matches('[data-gallery-choose]')) {
            pickerCategory = category;
            picked = [];
            pickerSearch.value = '';
            refreshPicker();
            picker.showModal();
        } else if (button.matches('[data-item-edit]')) {
            openDetails(item);
        } else if (button.matches('[data-item-remove]')) {
            removedPhotos.push(Number(item.dataset.id));
            item.remove();
            changed();
        } else if (button.matches('[data-category-remove]')) {
            const photos = [...itemsOf(category).children];
            if (photos.length && !window.confirm(`Remove “${nameOf(category) || 'this category'}” and its ${photos.length} photo(s)? They are deleted when you save.`)) return;
            if (category.dataset.id) removedCategories.push(Number(category.dataset.id));
            photos.forEach((photo) => removedPhotos.push(Number(photo.dataset.id)));
            category.remove();
            changed();
        } else if (button.matches('[data-category-up]')) {
            category.previousElementSibling?.before(category);
            changed();
        } else if (button.matches('[data-category-down]')) {
            category.nextElementSibling?.after(category);
            changed();
        } else if (button.matches('[data-item-earlier]')) {
            current.previousElementSibling?.before(current);
            showPosition();
            changed();
        } else if (button.matches('[data-item-later]')) {
            current.nextElementSibling?.after(current);
            showPosition();
            changed();
        } else if (button === saveButton) {
            save();
        }
    });
    list.addEventListener('input', (event) => {
        const item = event.target.closest('[data-gallery-item]');
        if (item) item.dataset.title = event.target.value.trim();
        if (item || event.target.matches('[data-category-name]')) changed();
    });
    list.addEventListener('change', (event) => {
        if (!event.target.matches('[data-gallery-files]')) return;
        const files = [...event.target.files];
        event.target.value = '';
        if (files.length) addPhotos(event.target.closest('[data-gallery-category]'), files);
    });

    /* Drag and drop: photos within and between categories, whole categories, and files from the computer. */
    let dragged = null;
    let moved = false;
    const clearTargets = () => list.querySelectorAll('.is-drop-target').forEach((target) => target.classList.remove('is-drop-target'));

    // A draggable parent stops text in the caption from being selected with the mouse.
    list.addEventListener('pointerdown', (event) => {
        const item = event.target.closest('[data-gallery-item]');
        if (item) item.draggable = !event.target.matches('[data-item-caption]');
    });
    list.addEventListener('dragstart', (event) => {
        const handle = event.target.closest?.('[data-category-handle]');
        dragged = handle ? handle.closest('[data-gallery-category]') : event.target.closest?.('[data-gallery-item]');
        if (!dragged) return;
        moved = false;
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', '');
        if (handle) event.dataTransfer.setDragImage(dragged, 20, 20);
        dragged.classList.add('is-dragging');
    });
    list.addEventListener('dragover', (event) => {
        const category = event.target.closest('[data-gallery-category]');
        if (!category) return;
        if (!dragged) {
            if (!event.dataTransfer.types.includes('Files')) return;
            event.preventDefault();
            clearTargets();
            category.querySelector('[data-category-drop]').classList.add('is-drop-target');
            return;
        }
        event.preventDefault();
        if (dragged.matches('[data-gallery-category]')) {
            if (category === dragged) return;
            const box = category.getBoundingClientRect();
            category[event.clientY < box.top + box.height / 2 ? 'before' : 'after'](dragged);
            moved = true;
            return;
        }
        const over = event.target.closest('[data-gallery-item]');
        if (over === dragged) return;
        if (over) {
            const box = over.getBoundingClientRect();
            over[event.clientX < box.left + box.width / 2 ? 'before' : 'after'](dragged);
            moved = true;
        } else if (!category.contains(dragged)) {
            itemsOf(category).append(dragged);
            moved = true;
        }
    });
    list.addEventListener('dragleave', (event) => {
        if (!list.contains(event.relatedTarget)) clearTargets();
    });
    list.addEventListener('drop', (event) => {
        event.preventDefault();
        clearTargets();
        if (dragged) return;
        const category = event.target.closest('[data-gallery-category]');
        const files = [...event.dataTransfer.files].filter((file) => file.type.startsWith('image/'));
        if (category && files.length) addPhotos(category, files);
    });
    list.addEventListener('dragend', () => {
        dragged?.classList.remove('is-dragging');
        dragged = null;
        if (moved) changed();
    });

    /* Saving */
    const save = async () => {
        const rows = categories();
        rows.forEach((category) => {
            category.querySelector('[data-category-errors]').replaceChildren();
            category.querySelector('[data-category-name]').removeAttribute('aria-invalid');
        });
        saveButton.disabled = true;
        state.textContent = 'Saving…';
        const body = JSON.stringify({
            categories: rows.map((category) => ({
                id: Number(category.dataset.id) || null,
                name: nameOf(category),
                photos: [...itemsOf(category).children].map((item) => ({
                    id: Number(item.dataset.id),
                    title: item.dataset.title,
                    description: item.dataset.description,
                    alt: item.dataset.alt,
                    is_visible: item.dataset.visible === '1',
                })),
            })),
            removed_categories: removedCategories,
            removed_photos: removedPhotos,
        });

        let result;
        try {
            result = await request(editor.dataset.saveUrl, { method: 'PUT', body, headers: { 'Content-Type': 'application/json' } });
        } catch {
            result = { ok: false, status: 0, data: {} };
        }
        if (result.ok) {
            dirty = false;
            window.location.reload();
            return;
        }
        saveButton.disabled = false;
        state.textContent = result.status === 422 ? 'Not saved. Please correct the marked categories.' : `Not saved. ${problem(result)}`;
        Object.entries(result.data.errors ?? {}).forEach(([key, messages]) => {
            const category = rows[Number(key.split('.')[1])];
            if (!category) return;
            showError(category, messages[0]);
            if (key.endsWith('.name')) category.querySelector('[data-category-name]').setAttribute('aria-invalid', 'true');
        });
        editor.querySelector('[aria-invalid="true"]')?.focus();
    };

    window.addEventListener('beforeunload', (event) => {
        if (dirty || uploads > 0) event.preventDefault();
    });
    refresh();
}
