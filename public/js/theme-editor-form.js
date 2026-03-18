(function () {
    const form = document.querySelector('[data-theme-editor-form]');
    const saveButton = document.querySelector('[data-theme-save-button]');
    const resetButton = document.querySelector('[data-theme-reset-button]');
    const preview = document.querySelector('[data-theme-live-preview]');
    const themeNameInput = document.querySelector('[data-theme-name-input]');
    const previewName = document.querySelector('[data-theme-preview-name]');
    const radiusInput = document.querySelector('[data-theme-radius-input]');

    if (!(form instanceof HTMLFormElement) || !(saveButton instanceof HTMLButtonElement)) {
        return;
    }

    const fields = Array.from(form.elements).filter(function (field) {
        if (
            !(
                field instanceof HTMLInputElement
                || field instanceof HTMLSelectElement
                || field instanceof HTMLTextAreaElement
            )
        ) {
            return false;
        }

        return Boolean(field.name);
    });

    let isSubmitting = false;
    let openPopoverToken = '';
    const initialState = serializeForm();
    const pickerByToken = new Map();
    const textByToken = new Map();
    const hexByToken = new Map();
    const swatchByToken = new Map();
    const popoverByToken = new Map();

    form.querySelectorAll('[data-theme-token-picker]').forEach(function (field) {
        if (field instanceof HTMLInputElement) {
            pickerByToken.set(field.dataset.tokenKey || '', field);
        }
    });

    form.querySelectorAll('[data-theme-token-text]').forEach(function (field) {
        if (field instanceof HTMLInputElement) {
            textByToken.set(field.dataset.tokenKey || '', field);
        }
    });

    form.querySelectorAll('[data-theme-token-hex]').forEach(function (field) {
        if (field instanceof HTMLInputElement) {
            hexByToken.set(field.dataset.tokenKey || '', field);
        }
    });

    form.querySelectorAll('[data-theme-token-swatch]').forEach(function (field) {
        if (field instanceof HTMLButtonElement) {
            swatchByToken.set(field.dataset.tokenKey || '', field);
        }
    });

    form.querySelectorAll('[data-theme-token-popover]').forEach(function (field) {
        if (field instanceof HTMLElement) {
            popoverByToken.set(field.dataset.tokenKey || '', field);
        }
    });

    function serializeField(field) {
        if (field instanceof HTMLInputElement) {
            if (field.type === 'checkbox' || field.type === 'radio') {
                return field.checked ? '1' : '0';
            }

            return field.value;
        }

        if (field instanceof HTMLSelectElement || field instanceof HTMLTextAreaElement) {
            return field.value;
        }

        return '';
    }

    function serializeForm() {
        return JSON.stringify(fields.map(function (field) {
            return [
                field.name,
                serializeField(field),
            ];
        }));
    }

    function isDirty() {
        return serializeForm() !== initialState;
    }

    function syncActionState() {
        const dirty = isDirty();
        saveButton.disabled = isSubmitting || !dirty;

        if (resetButton instanceof HTMLButtonElement) {
            resetButton.disabled = isSubmitting || !dirty;
        }
    }

    function normalizeHexValue(value) {
        const trimmed = value.trim().toLowerCase();

        if (/^#?[0-9a-f]{3}$/i.test(trimmed)) {
            const compact = trimmed.replace('#', '');
            return `#${compact[0]}${compact[0]}${compact[1]}${compact[1]}${compact[2]}${compact[2]}`;
        }

        if (/^#?[0-9a-f]{6}$/i.test(trimmed)) {
            return trimmed.startsWith('#') ? trimmed : `#${trimmed}`;
        }

        return trimmed;
    }

    function isHexColor(value) {
        return /^#([0-9a-f]{6})$/i.test(value.trim());
    }

    function previewVariableName(tokenKey) {
        return `--theme-preview-${tokenKey}`;
    }

    function syncPreviewToken(tokenKey, value) {
        if (!(preview instanceof HTMLElement) || !tokenKey) {
            return;
        }

        preview.style.setProperty(previewVariableName(tokenKey), value);
    }

    function syncSwatch(tokenKey, value) {
        const swatchField = swatchByToken.get(tokenKey);
        const pickerField = pickerByToken.get(tokenKey);

        if (!isHexColor(value)) {
            return;
        }

        if (swatchField instanceof HTMLButtonElement) {
            swatchField.style.setProperty('--theme-color-swatch', value.trim());
        }

        if (pickerField instanceof HTMLInputElement) {
            pickerField.value = value.trim();
        }
    }

    function syncPickerFromText(tokenKey) {
        const textField = textByToken.get(tokenKey);
        const hexField = hexByToken.get(tokenKey);

        if (!(textField instanceof HTMLInputElement)) {
            return;
        }

        const normalizedValue = normalizeHexValue(textField.value);

        if (isHexColor(normalizedValue)) {
            syncSwatch(tokenKey, normalizedValue);
            if (hexField instanceof HTMLInputElement) {
                hexField.value = normalizedValue;
                hexField.removeAttribute('aria-invalid');
            }
        }
    }

    function closePopover(tokenKey) {
        const popover = popoverByToken.get(tokenKey);
        const swatch = swatchByToken.get(tokenKey);

        if (popover instanceof HTMLElement) {
            popover.hidden = true;
        }

        if (swatch instanceof HTMLButtonElement) {
            swatch.setAttribute('aria-expanded', 'false');
        }

        if (openPopoverToken === tokenKey) {
            openPopoverToken = '';
        }
    }

    function closeAllPopovers(exceptToken) {
        popoverByToken.forEach(function (_popover, tokenKey) {
            if (tokenKey !== exceptToken) {
                closePopover(tokenKey);
            }
        });
    }

    function openPopover(tokenKey) {
        const popover = popoverByToken.get(tokenKey);
        const swatch = swatchByToken.get(tokenKey);
        const pickerField = pickerByToken.get(tokenKey);

        if (!(popover instanceof HTMLElement) || !(swatch instanceof HTMLButtonElement)) {
            return;
        }

        closeAllPopovers(tokenKey);
        popover.hidden = false;
        swatch.setAttribute('aria-expanded', 'true');
        openPopoverToken = tokenKey;

        if (pickerField instanceof HTMLInputElement) {
            pickerField.focus();
        }
    }

    function togglePopover(tokenKey) {
        const popover = popoverByToken.get(tokenKey);

        if (!(popover instanceof HTMLElement)) {
            return;
        }

        if (!popover.hidden) {
            closePopover(tokenKey);
            return;
        }

        openPopover(tokenKey);
    }

    function syncPreviewName() {
        if (!(themeNameInput instanceof HTMLInputElement) || !(previewName instanceof HTMLElement)) {
            return;
        }

        previewName.textContent = themeNameInput.value.trim() || 'Theme Name';
    }

    function syncPreviewRadius() {
        if (!(preview instanceof HTMLElement) || !(radiusInput instanceof HTMLInputElement)) {
            return;
        }

        preview.style.setProperty('--theme-preview-radius', radiusInput.value.trim() || '10px');
    }

    function syncAllPreview() {
        syncPreviewName();
        syncPreviewRadius();
        textByToken.forEach(function (textField, tokenKey) {
            syncPreviewToken(tokenKey, textField.value);
            syncPickerFromText(tokenKey);
        });
    }

    fields.forEach(function (field) {
        field.addEventListener('input', syncActionState);
        field.addEventListener('change', syncActionState);
    });

    pickerByToken.forEach(function (pickerField, tokenKey) {
        pickerField.addEventListener('input', function () {
            const textField = textByToken.get(tokenKey);
            const hexField = hexByToken.get(tokenKey);

            if (textField instanceof HTMLInputElement) {
                textField.value = pickerField.value;
                syncPreviewToken(tokenKey, pickerField.value);
                syncSwatch(tokenKey, pickerField.value);
                if (hexField instanceof HTMLInputElement) {
                    hexField.value = pickerField.value;
                    hexField.removeAttribute('aria-invalid');
                }
                syncActionState();
            }
        });
    });

    textByToken.forEach(function (textField, tokenKey) {
        textField.addEventListener('input', function () {
            syncPreviewToken(tokenKey, textField.value);
            syncPickerFromText(tokenKey);
        });

        textField.addEventListener('change', function () {
            syncPreviewToken(tokenKey, textField.value);
            syncPickerFromText(tokenKey);
        });
    });

    hexByToken.forEach(function (hexField, tokenKey) {
        hexField.addEventListener('input', function () {
            const normalizedValue = normalizeHexValue(hexField.value);
            const textField = textByToken.get(tokenKey);

            if (isHexColor(normalizedValue) && textField instanceof HTMLInputElement) {
                hexField.value = normalizedValue;
                hexField.removeAttribute('aria-invalid');
                textField.value = normalizedValue;
                syncPreviewToken(tokenKey, normalizedValue);
                syncSwatch(tokenKey, normalizedValue);
                syncActionState();
                return;
            }

            hexField.setAttribute('aria-invalid', 'true');
        });

        hexField.addEventListener('blur', function () {
            syncPickerFromText(tokenKey);
        });
    });

    swatchByToken.forEach(function (swatchField, tokenKey) {
        swatchField.addEventListener('click', function (event) {
            event.preventDefault();
            event.stopPropagation();
            togglePopover(tokenKey);
        });
    });

    if (themeNameInput instanceof HTMLInputElement) {
        themeNameInput.addEventListener('input', syncPreviewName);
        themeNameInput.addEventListener('change', syncPreviewName);
    }

    if (radiusInput instanceof HTMLInputElement) {
        radiusInput.addEventListener('input', syncPreviewRadius);
        radiusInput.addEventListener('change', syncPreviewRadius);
    }

    if (resetButton instanceof HTMLButtonElement) {
        resetButton.addEventListener('click', function () {
            if (!isDirty() || isSubmitting) {
                syncActionState();
                return;
            }

            form.reset();
            closeAllPopovers('');
            syncAllPreview();
            syncActionState();
        });
    }

    form.addEventListener('submit', function (event) {
        if (!isDirty()) {
            event.preventDefault();
            syncActionState();
            return;
        }

        isSubmitting = true;
        syncActionState();
    });

    document.addEventListener('click', function (event) {
        if (!(event.target instanceof Element)) {
            return;
        }

        if (event.target.closest('[data-theme-color-picker-shell]')) {
            return;
        }

        closeAllPopovers('');
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && openPopoverToken) {
            closePopover(openPopoverToken);
        }
    });

    syncAllPreview();
    syncActionState();
})();
