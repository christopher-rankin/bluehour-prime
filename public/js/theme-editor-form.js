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
        return field instanceof HTMLInputElement
            || field instanceof HTMLSelectElement
            || field instanceof HTMLTextAreaElement;
    });

    let isSubmitting = false;
    const initialState = serializeForm();
    const pickerByToken = new Map();
    const textByToken = new Map();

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

    function syncPickerFromText(tokenKey) {
        const textField = textByToken.get(tokenKey);
        const pickerField = pickerByToken.get(tokenKey);

        if (!(textField instanceof HTMLInputElement) || !(pickerField instanceof HTMLInputElement)) {
            return;
        }

        if (isHexColor(textField.value)) {
            pickerField.value = textField.value.trim();
        }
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
            if (textField instanceof HTMLInputElement) {
                textField.value = pickerField.value;
                syncPreviewToken(tokenKey, pickerField.value);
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

    syncAllPreview();
    syncActionState();
})();
