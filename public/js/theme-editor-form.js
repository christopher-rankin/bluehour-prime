(function () {
    const form = document.querySelector('[data-theme-editor-form]');
    const saveButton = document.querySelector('[data-theme-save-button]');
    const resetButton = document.querySelector('[data-theme-reset-button]');
    const preview = document.querySelector('[data-theme-live-preview]');
    const previewCanvas = document.querySelector('.theme-editor-live-preview');
    const themeNameInput = document.querySelector('[data-theme-name-input]');
    const previewName = document.querySelector('[data-theme-preview-name]');
    const radiusInput = document.querySelector('[data-theme-radius-input]');
    const previewTooltipBox = document.querySelector('[data-theme-preview-tooltip-box]');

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
    const initialState = serializeForm();
    const pickerByToken = new Map();
    const textByToken = new Map();
    const initialTokenValues = new Map();
    const previewTooltipTargets = Array.from(document.querySelectorAll('[data-theme-preview-tooltip]'));
    let activeTooltipTarget = null;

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

    textByToken.forEach(function (field, tokenKey) {
        initialTokenValues.set(tokenKey, field.value);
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

        syncPreviewTooltips();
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

    function formatTokenValue(value) {
        const normalized = normalizeHexValue(value || '');

        if (isHexColor(normalized)) {
            return normalized;
        }

        return (value || '').trim() || 'Not set';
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

        const normalizedValue = normalizeHexValue(textField.value);

        if (isHexColor(normalizedValue)) {
            pickerField.value = normalizedValue;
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

    function tokenHasUnsavedChange(tokenKey) {
        const textField = textByToken.get(tokenKey);
        const initialValue = initialTokenValues.get(tokenKey) || '';

        if (!(textField instanceof HTMLInputElement)) {
            return false;
        }

        return normalizeHexValue(textField.value) !== normalizeHexValue(initialValue);
    }

    function buildPreviewTooltipText(target) {
        const tokenKey = target.dataset.tokenKey || '';
        const tokenLabel = target.dataset.tokenLabel || 'Preview Element';

        if (!tokenKey) {
            return tokenLabel;
        }

        const currentField = textByToken.get(tokenKey);
        const currentValue = formatTokenValue(currentField instanceof HTMLInputElement ? currentField.value : '');

        if (!isDirty()) {
            return `${tokenLabel}\nCurrent: ${currentValue}`;
        }

        const originalValue = formatTokenValue(initialTokenValues.get(tokenKey) || '');

        if (tokenHasUnsavedChange(tokenKey)) {
            return `${tokenLabel}\nOriginal: ${originalValue}\nUnsaved: ${currentValue}`;
        }

        return `${tokenLabel}\nOriginal: ${originalValue}`;
    }

    function positionPreviewTooltip(target) {
        if (!(previewCanvas instanceof HTMLElement) || !(previewTooltipBox instanceof HTMLElement)) {
            return;
        }

        const previewRect = previewCanvas.getBoundingClientRect();
        const targetRect = target.getBoundingClientRect();
        const tooltipWidth = previewTooltipBox.offsetWidth;
        const tooltipHeight = previewTooltipBox.offsetHeight;
        let left = targetRect.left - previewRect.left + (targetRect.width / 2) - (tooltipWidth / 2);
        let top = targetRect.top - previewRect.top - tooltipHeight - 10;

        left = Math.max(10, Math.min(left, previewCanvas.clientWidth - tooltipWidth - 10));

        if (top < 10) {
            top = targetRect.bottom - previewRect.top + 10;
        }

        previewTooltipBox.style.left = `${left}px`;
        previewTooltipBox.style.top = `${top}px`;
    }

    function showPreviewTooltip(target) {
        if (!(previewTooltipBox instanceof HTMLElement)) {
            return;
        }

        activeTooltipTarget = target;
        previewTooltipBox.hidden = false;
        previewTooltipBox.textContent = buildPreviewTooltipText(target);
        positionPreviewTooltip(target);
    }

    function hidePreviewTooltip(target) {
        if (!(previewTooltipBox instanceof HTMLElement) || activeTooltipTarget !== target) {
            return;
        }

        activeTooltipTarget = null;
        previewTooltipBox.hidden = true;
    }

    function syncPreviewTooltips() {
        previewTooltipTargets.forEach(function (target) {
            if (!(target instanceof HTMLElement)) {
                return;
            }

            target.setAttribute('aria-label', buildPreviewTooltipText(target));
        });

        if (activeTooltipTarget instanceof HTMLElement) {
            previewTooltipBox.textContent = buildPreviewTooltipText(activeTooltipTarget);
            positionPreviewTooltip(activeTooltipTarget);
        }
    }

    function syncAllPreview() {
        syncPreviewName();
        syncPreviewRadius();

        textByToken.forEach(function (textField, tokenKey) {
            syncPreviewToken(tokenKey, textField.value);
            syncPickerFromText(tokenKey);
        });

        syncPreviewTooltips();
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

    previewTooltipTargets.forEach(function (target) {
        if (!(target instanceof HTMLElement)) {
            return;
        }

        target.addEventListener('mouseenter', function () {
            showPreviewTooltip(target);
        });

        target.addEventListener('mouseleave', function () {
            hidePreviewTooltip(target);
        });

        target.addEventListener('focus', function () {
            showPreviewTooltip(target);
        }, true);

        target.addEventListener('blur', function () {
            hidePreviewTooltip(target);
        }, true);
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
