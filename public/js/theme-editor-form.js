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
    const textByToken = new Map();
    const hexByToken = new Map();
    const swatchByToken = new Map();
    const popoverByToken = new Map();
    const previewByToken = new Map();
    const channelsByToken = new Map();
    const channelValuesByToken = new Map();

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

    form.querySelectorAll('[data-theme-token-preview]').forEach(function (field) {
        if (field instanceof HTMLElement) {
            previewByToken.set(field.dataset.tokenKey || '', field);
        }
    });

    form.querySelectorAll('[data-theme-token-channel]').forEach(function (field) {
        if (!(field instanceof HTMLInputElement)) {
            return;
        }

        const tokenKey = field.dataset.tokenKey || '';
        const channel = field.dataset.channel || '';

        if (!channelsByToken.has(tokenKey)) {
            channelsByToken.set(tokenKey, new Map());
        }

        channelsByToken.get(tokenKey).set(channel, field);
    });

    form.querySelectorAll('[data-theme-token-channel-value]').forEach(function (field) {
        if (!(field instanceof HTMLOutputElement)) {
            return;
        }

        const tokenKey = field.dataset.tokenKey || '';
        const channel = field.dataset.channel || '';

        if (!channelValuesByToken.has(tokenKey)) {
            channelValuesByToken.set(tokenKey, new Map());
        }

        channelValuesByToken.get(tokenKey).set(channel, field);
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

    function clampChannel(value) {
        return Math.max(0, Math.min(255, Number.parseInt(String(value), 10) || 0));
    }

    function hexToRgb(value) {
        const normalizedValue = normalizeHexValue(value);

        if (!isHexColor(normalizedValue)) {
            return null;
        }

        return {
            red: Number.parseInt(normalizedValue.slice(1, 3), 16),
            green: Number.parseInt(normalizedValue.slice(3, 5), 16),
            blue: Number.parseInt(normalizedValue.slice(5, 7), 16),
        };
    }

    function rgbToHex(rgb) {
        return `#${[rgb.red, rgb.green, rgb.blue].map(function (channel) {
            return clampChannel(channel).toString(16).padStart(2, '0');
        }).join('')}`;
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

        if (!(swatchField instanceof HTMLButtonElement) || !isHexColor(value)) {
            return;
        }

        swatchField.style.setProperty('--theme-color-swatch', value.trim());
    }

    function syncPopoverPreview(tokenKey, value) {
        const previewField = previewByToken.get(tokenKey);

        if (!(previewField instanceof HTMLElement) || !isHexColor(value)) {
            return;
        }

        previewField.style.setProperty('--theme-color-swatch', value.trim());
    }

    function syncChannelControls(tokenKey, rgb) {
        const channelFields = channelsByToken.get(tokenKey);
        const valueFields = channelValuesByToken.get(tokenKey);

        if (!(channelFields instanceof Map)) {
            return;
        }

        ['red', 'green', 'blue'].forEach(function (channel) {
            const value = clampChannel(rgb[channel]);
            const inputField = channelFields.get(channel);
            const outputField = valueFields instanceof Map ? valueFields.get(channel) : null;

            if (inputField instanceof HTMLInputElement) {
                inputField.value = String(value);
            }

            if (outputField instanceof HTMLOutputElement) {
                outputField.value = String(value);
                outputField.textContent = String(value);
            }
        });
    }

    function currentChannelRgb(tokenKey) {
        const channelFields = channelsByToken.get(tokenKey);

        if (!(channelFields instanceof Map)) {
            return null;
        }

        const redField = channelFields.get('red');
        const greenField = channelFields.get('green');
        const blueField = channelFields.get('blue');

        if (
            !(redField instanceof HTMLInputElement)
            || !(greenField instanceof HTMLInputElement)
            || !(blueField instanceof HTMLInputElement)
        ) {
            return null;
        }

        return {
            red: clampChannel(redField.value),
            green: clampChannel(greenField.value),
            blue: clampChannel(blueField.value),
        };
    }

    function applyHexToControls(tokenKey, value) {
        const normalizedValue = normalizeHexValue(value);
        const rgb = hexToRgb(normalizedValue);
        const hexField = hexByToken.get(tokenKey);

        if (!rgb) {
            if (hexField instanceof HTMLInputElement) {
                hexField.setAttribute('aria-invalid', 'true');
            }

            return false;
        }

        if (hexField instanceof HTMLInputElement) {
            hexField.value = normalizedValue;
            hexField.removeAttribute('aria-invalid');
        }

        syncSwatch(tokenKey, normalizedValue);
        syncPopoverPreview(tokenKey, normalizedValue);
        syncChannelControls(tokenKey, rgb);

        return true;
    }

    function syncEditorFromText(tokenKey) {
        const textField = textByToken.get(tokenKey);

        if (!(textField instanceof HTMLInputElement)) {
            return;
        }

        applyHexToControls(tokenKey, textField.value);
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
        const hexField = hexByToken.get(tokenKey);

        if (!(popover instanceof HTMLElement) || !(swatch instanceof HTMLButtonElement)) {
            return;
        }

        closeAllPopovers(tokenKey);
        popover.hidden = false;
        swatch.setAttribute('aria-expanded', 'true');
        openPopoverToken = tokenKey;

        if (hexField instanceof HTMLInputElement) {
            hexField.focus();
            hexField.select();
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
            syncEditorFromText(tokenKey);
        });
    }

    fields.forEach(function (field) {
        field.addEventListener('input', syncActionState);
        field.addEventListener('change', syncActionState);
    });

    textByToken.forEach(function (textField, tokenKey) {
        textField.addEventListener('input', function () {
            syncPreviewToken(tokenKey, textField.value);
            syncEditorFromText(tokenKey);
        });

        textField.addEventListener('change', function () {
            syncPreviewToken(tokenKey, textField.value);
            syncEditorFromText(tokenKey);
        });
    });

    hexByToken.forEach(function (hexField, tokenKey) {
        hexField.addEventListener('input', function () {
            const normalizedValue = normalizeHexValue(hexField.value);
            const textField = textByToken.get(tokenKey);

            if (isHexColor(normalizedValue) && textField instanceof HTMLInputElement) {
                textField.value = normalizedValue;
                syncPreviewToken(tokenKey, normalizedValue);
                applyHexToControls(tokenKey, normalizedValue);
                syncActionState();
                return;
            }

            hexField.setAttribute('aria-invalid', 'true');
        });

        hexField.addEventListener('blur', function () {
            syncEditorFromText(tokenKey);
        });
    });

    channelsByToken.forEach(function (channelFields, tokenKey) {
        channelFields.forEach(function (channelField) {
            channelField.addEventListener('input', function () {
                const textField = textByToken.get(tokenKey);
                const rgb = currentChannelRgb(tokenKey);

                if (!(textField instanceof HTMLInputElement) || !rgb) {
                    return;
                }

                const hexValue = rgbToHex(rgb);
                textField.value = hexValue;
                syncPreviewToken(tokenKey, hexValue);
                applyHexToControls(tokenKey, hexValue);
                syncActionState();
            });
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
