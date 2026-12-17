const systemBrand = document.querySelector('[data-system-brand]');

document.querySelectorAll('form[data-live-search]').forEach((form) => {
    const searchInput = form.querySelector('[data-live-search-input]');

    if (!(form instanceof HTMLFormElement) || !(searchInput instanceof HTMLInputElement)) {
        throw new Error('A live-search form must contain a search input.');
    }

    let searchWasChanged = false;
    let searchTimeout;

    searchInput.addEventListener('input', () => {
        searchWasChanged = true;
    });

    form.addEventListener('focusin', () => window.clearTimeout(searchTimeout));

    form.addEventListener('focusout', (event) => {
        if (!searchWasChanged || (event.relatedTarget instanceof Node && form.contains(event.relatedTarget))) {
            return;
        }

        searchTimeout = window.setTimeout(() => {
            searchWasChanged = false;
            form.requestSubmit();
        });
    });

    form.addEventListener('submit', () => {
        window.clearTimeout(searchTimeout);
        searchWasChanged = false;
    });
});

document.querySelectorAll('[data-product-live-search]').forEach((searchInput) => {
    const searchContainer = searchInput.closest('[data-product-search]');
    const searchForm = searchInput.closest('form');
    const searchSection = searchInput.closest('section');
    const resultsPanel = searchSection?.querySelector('[data-product-search-results]');
    const resultsList = resultsPanel?.querySelector('[data-product-search-list]');
    const resultsStatus = resultsPanel?.querySelector('[data-product-search-status]');
    const catalogDefault = searchSection?.querySelector('[data-product-catalog-default]');

    if (
        !(searchInput instanceof HTMLInputElement)
        || !(searchContainer instanceof HTMLElement)
        || !(searchForm instanceof HTMLFormElement)
        || !(resultsPanel instanceof HTMLElement)
        || !(resultsList instanceof HTMLUListElement)
        || !(resultsStatus instanceof HTMLElement)
        || !(catalogDefault instanceof HTMLElement)
    ) {
        throw new Error('The product search input must be connected to a results panel.');
    }

    let searchTimeout;
    let activeRequest;

    const closeResults = () => {
        resultsPanel.hidden = true;
        catalogDefault.hidden = false;
        searchInput.setAttribute('aria-expanded', 'false');
        resultsList.replaceChildren();
        resultsStatus.textContent = '';
    };

    const showResults = () => {
        resultsPanel.hidden = false;
        catalogDefault.hidden = true;
        searchInput.setAttribute('aria-expanded', 'true');
    };

    const renderProducts = (products, searchTerm) => {
        resultsList.replaceChildren();

        if (products.length === 0) {
            resultsStatus.textContent = `Aucun article ne correspond à « ${searchTerm} ».`;
            return;
        }

        resultsStatus.textContent = '';

        products.forEach((product) => {
            const listItem = document.createElement('li');
            const link = document.createElement('a');
            const image = document.createElement('span');
            const details = document.createElement('span');
            const name = document.createElement('span');
            const reference = document.createElement('span');
            const stock = document.createElement('span');

            link.href = product.url;
            link.className = 'flex items-center gap-3 px-4 py-3 transition hover:bg-slate-50 focus:bg-slate-50 focus:outline-none';
            image.className = 'flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-slate-100 text-sm font-bold text-slate-400';
            if (product.image_url) {
                const productImage = document.createElement('img');
                productImage.src = product.image_url;
                productImage.alt = '';
                productImage.className = 'h-full w-full object-cover';
                image.append(productImage);
            } else {
                image.textContent = product.name.trim().charAt(0).toUpperCase();
            }
            details.className = 'grid min-w-0 flex-1 gap-1';
            name.className = 'truncate text-sm font-semibold text-slate-900';
            name.textContent = product.name;
            reference.className = 'truncate text-xs text-slate-500';
            reference.textContent = `${product.sku}${product.category ? ` · ${product.category}` : ''}`;
            stock.className = 'shrink-0 text-xs font-medium text-slate-600';
            stock.textContent = `${product.stock} ${product.unit} · ${new Intl.NumberFormat('fr-FR').format(product.unit_price)} F`;

            details.append(name, reference);
            link.append(image, details, stock);
            listItem.append(link);
            resultsList.append(listItem);
        });

        resultsStatus.textContent = `${products.length} résultat(s)${products.length === 12 ? ' · Affinez la recherche pour plus de précision.' : ''}`;
    };

    searchInput.addEventListener('input', () => {
        window.clearTimeout(searchTimeout);
        activeRequest?.abort();

        const searchTerm = searchInput.value.trim();

        if (!searchTerm) {
            closeResults();

            const currentUrl = new URL(window.location.href);
            if (currentUrl.searchParams.has('search')) {
                currentUrl.searchParams.delete('search');
                currentUrl.searchParams.delete('page');
                window.location.assign(currentUrl);
            }

            return;
        }

        showResults();
        resultsList.replaceChildren();
        resultsStatus.textContent = 'Recherche en cours…';

        searchTimeout = window.setTimeout(async () => {
            const request = new AbortController();
            activeRequest = request;

            try {
                const url = new URL(searchInput.dataset.searchUrl, window.location.origin);
                url.searchParams.set('q', searchTerm);

                const response = await fetch(url, {
                    headers: { Accept: 'application/json' },
                    signal: request.signal,
                });

                if (!response.ok) {
                    throw new Error(`Product search failed with status ${response.status}.`);
                }

                const payload = await response.json();

                if (activeRequest !== request || searchInput.value.trim() !== searchTerm) {
                    return;
                }

                if (!Array.isArray(payload.products)) {
                    throw new Error('Product search returned an invalid response.');
                }

                renderProducts(payload.products, searchTerm);
            } catch (error) {
                if (activeRequest !== request || searchInput.value.trim() !== searchTerm) {
                    return;
                }

                if (error instanceof DOMException && error.name === 'AbortError') {
                    return;
                }

                console.error('Unable to search products.', error);
                resultsList.replaceChildren();
                resultsStatus.textContent = 'La recherche est momentanément indisponible.';
            }
        }, 150);
    });

    searchForm.addEventListener('submit', (event) => {
        if (!searchInput.value.trim()) {
            return;
        }

        event.preventDefault();
        searchInput.dispatchEvent(new Event('input', { bubbles: true }));
    });

    searchInput.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            searchInput.value = '';
            searchInput.dispatchEvent(new Event('input', { bubbles: true }));
        }
    });

    if (searchInput.value.trim()) {
        searchInput.dispatchEvent(new Event('input', { bubbles: true }));
    }
});

if (systemBrand instanceof HTMLElement) {
    const brandColors = {
        '--brand-primary': systemBrand.dataset.brandPrimary,
        '--brand-secondary': systemBrand.dataset.brandSecondary,
        '--brand-accent': systemBrand.dataset.brandAccent,
    };

    for (const [property, value] of Object.entries(brandColors)) {
        if (value && /^#[\da-f]{6}$/i.test(value)) {
            document.documentElement.style.setProperty(property, value);
        }
    }
}

const productImageMaximumBytes = 800 * 1024;
const productImageMaximumDimension = 1600;

async function optimizeProductImage(file) {
    const bitmap = await createImageBitmap(file);

    try {
        const canvas = document.createElement('canvas');
        let maximumDimension = Math.min(productImageMaximumDimension, Math.max(bitmap.width, bitmap.height));

        do {
            const scale = maximumDimension / Math.max(bitmap.width, bitmap.height);
            canvas.width = Math.max(1, Math.round(bitmap.width * scale));
            canvas.height = Math.max(1, Math.round(bitmap.height * scale));

            const context = canvas.getContext('2d');

            if (!context) {
                throw new Error('A canvas context could not be created.');
            }

            context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);

            const blob = await new Promise((resolve, reject) => {
                canvas.toBlob((result) => {
                    if (result) {
                        resolve(result);
                        return;
                    }

                    reject(new Error('The image could not be converted to WebP.'));
                }, 'image/webp', 0.8);
            });

            if (blob.size <= productImageMaximumBytes) {
                const filename = file.name.replace(/\.[^.]+$/, '') || 'product-image';

                return new File([blob], `${filename}.webp`, {
                    type: 'image/webp',
                    lastModified: file.lastModified,
                });
            }

            maximumDimension = Math.floor(maximumDimension * 0.8);
        } while (maximumDimension >= 160);

        throw new Error('The optimized image remains above the upload limit.');
    } finally {
        bitmap.close();
    }
}

document.querySelectorAll('[data-product-image-input]').forEach((input) => {
    let selectionId = 0;
    const status = input.closest('label')?.querySelector('[data-image-upload-status]');

    input.addEventListener('change', async () => {
        const currentSelectionId = ++selectionId;
        const image = input.files?.[0];

        input.setCustomValidity('');

        if (!image || image.size <= productImageMaximumBytes) {
            if (status) {
                status.textContent = '';
            }

            return;
        }

        input.setCustomValidity('La photo est en cours de préparation.');

        if (status) {
            status.textContent = 'Optimisation de la photo en cours…';
        }

        try {
            const optimizedImage = await optimizeProductImage(image);

            if (currentSelectionId !== selectionId) {
                return;
            }

            const transfer = new DataTransfer();
            transfer.items.add(optimizedImage);
            input.files = transfer.files;
            input.setCustomValidity('');

            if (status) {
                status.textContent = 'Photo optimisée et prête à être envoyée.';
            }
        } catch (error) {
            if (currentSelectionId !== selectionId) {
                return;
            }

            const message = 'Impossible d’optimiser cette photo. Choisissez un autre fichier JPG, PNG ou WebP.';

            input.value = '';
            input.setCustomValidity(message);

            if (status) {
                status.textContent = message;
            }

            console.error('Unable to optimize the selected product image.', error);
        }
    });
});

document.querySelectorAll('form[data-modal-title]').forEach((form, index) => {
    const dialog = document.createElement('dialog');
    const dialogId = form.dataset.modalId || `${form.id || 'merchant-form'}-dialog-${index}`;
    const trigger = form.dataset.modalTriggerId
        ? document.getElementById(form.dataset.modalTriggerId)
        : null;
    const openButton = trigger || document.createElement('button');
    const linkedCard = form.closest('a');
    const header = document.createElement('header');
    const title = document.createElement('h2');
    const closeButton = document.createElement('button');

    dialog.id = dialogId;
    dialog.className = 'merchant-form-modal';
    dialog.dataset.size = form.dataset.modalSize || 'default';
    dialog.setAttribute('aria-labelledby', `${dialogId}-title`);

    header.className = 'merchant-form-modal__header';
    title.id = `${dialogId}-title`;
    title.className = 'merchant-form-modal__title';
    title.textContent = form.dataset.modalTitle;

    closeButton.type = 'button';
    closeButton.className = 'merchant-form-modal__close';
    closeButton.setAttribute('aria-label', 'Fermer la fenêtre');
    closeButton.textContent = '×';
    closeButton.addEventListener('click', () => dialog.close());

    header.append(title, closeButton);

    if (!trigger) {
        openButton.type = 'button';
        openButton.className = 'merchant-form-modal__trigger';
        openButton.textContent = form.dataset.modalTrigger || form.dataset.modalTitle;

        if (linkedCard) {
            linkedCard.before(openButton);
            openButton.addEventListener('click', (event) => event.stopPropagation());
        } else {
            form.before(openButton);
        }
    }

    form.classList.add('merchant-form-modal__form');
    form.setAttribute('aria-labelledby', title.id);
    form.querySelector('h2')?.classList.add('sr-only');
    if (form.dataset.modalKey && !form.querySelector('[name="_modal_form"]')) {
        const modalMarker = document.createElement('input');
        modalMarker.type = 'hidden';
        modalMarker.name = '_modal_form';
        modalMarker.value = form.dataset.modalKey;
        form.append(modalMarker);
    }

    dialog.append(header, form);
    document.body.append(dialog);

    openButton.setAttribute('aria-haspopup', 'dialog');
    openButton.setAttribute('aria-controls', dialogId);
    openButton.addEventListener('click', () => dialog.showModal());
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) {
            dialog.close();
        }
    });
    dialog.addEventListener('close', () => openButton.focus());

    if (form.dataset.modalReopen === 'true') {
        dialog.showModal();
    }
});

document.querySelectorAll('[data-product-details-target]').forEach((openButton) => {
    const dialogId = openButton.dataset.productDetailsTarget;
    const dialog = document.getElementById(dialogId);

    if (!(dialog instanceof HTMLDialogElement)) {
        throw new Error(`Product details dialog "${dialogId}" was not found.`);
    }

    openButton.setAttribute('aria-controls', dialogId);
    openButton.addEventListener('click', () => dialog.showModal());

    dialog.querySelectorAll('[data-product-details-close]').forEach((closeButton) => {
        closeButton.addEventListener('click', () => dialog.close());
    });

    dialog.querySelectorAll('[data-product-details-edit-trigger]').forEach((editButton) => {
        editButton.addEventListener('click', () => {
            const editTrigger = document.getElementById(editButton.dataset.productDetailsEditTrigger);

            if (!(editTrigger instanceof HTMLButtonElement)) {
                throw new Error(`Product edit trigger "${editButton.dataset.productDetailsEditTrigger}" was not found.`);
            }

            dialog.addEventListener('close', () => editTrigger.click(), { once: true });
            dialog.close();
        });
    });

    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) {
            dialog.close();
        }
    });
    dialog.addEventListener('close', () => openButton.focus());
});
