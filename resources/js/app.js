const systemBrand = document.querySelector('[data-system-brand]');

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
