(function () {
    const form = document.querySelector('[data-theme-editor-form]');
    const saveButton = document.querySelector('[data-theme-save-button]');
    const resetButton = document.querySelector('[data-theme-reset-button]');
    const preview = document.querySelector('[data-theme-live-preview]');
    const previewCanvas = document.querySelector('.theme-editor-live-preview');
    const themeNameInput = document.querySelector('[data-theme-name-input]');
    const previewName = document.querySelector('[data-theme-preview-name]');
    const radiusInput = document.querySelector('[data-theme-radius-input]');
    const customMenuStripeToggle = document.querySelector('[data-theme-custom-menu-stripe-toggle]');
    const customMenuStripePresetSelect = document.querySelector('[data-theme-custom-menu-stripe-preset]');
    const previewTooltipBox = document.querySelector('[data-theme-preview-tooltip-box]');
    const body = document.body;
    const backgroundAssetGrid = document.querySelector('[data-theme-background-asset-grid]');
    const backgroundWidthInput = document.querySelector('[data-theme-background-attr="width"]');
    const backgroundHeightInput = document.querySelector('[data-theme-background-attr="height"]');
    const backgroundPositionXInput = document.querySelector('[data-theme-background-attr="position-x"]');
    const backgroundPositionYInput = document.querySelector('[data-theme-background-attr="position-y"]');
    const backgroundOpacityInput = document.querySelector('[data-theme-background-attr="opacity"]');
    const backgroundLinkDimensionsInput = document.querySelector('[data-theme-background-link-dimensions]');
    const backgroundPresetLabelInput = document.querySelector('[data-theme-background-preset-label]');
    const backgroundPresetSubmit = document.querySelector('[data-theme-background-preset-submit]');
    const backgroundPresetSourceInput = document.querySelector('[data-theme-background-preset-source]');
    const backgroundPresetWidthInput = document.querySelector('[data-theme-background-preset-width]');
    const backgroundPresetHeightInput = document.querySelector('[data-theme-background-preset-height]');
    const backgroundPresetPositionXInput = document.querySelector('[data-theme-background-preset-position-x]');
    const backgroundPresetPositionYInput = document.querySelector('[data-theme-background-preset-position-y]');
    const backgroundPresetOpacityInput = document.querySelector('[data-theme-background-preset-opacity]');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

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
    const initialBackgroundAssetValues = new Map();
    const backgroundValueByAttr = new Map();
    const previewTooltipTargets = Array.from(document.querySelectorAll('[data-theme-preview-tooltip]'));
    let activeTooltipTarget = null;

    if (body instanceof HTMLBodyElement) {
        body.dataset.themeEditorPage = 'true';
    }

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

    backgroundAssetFields().forEach(function (field) {
        if (!(field instanceof HTMLInputElement)) {
            return;
        }

        initialBackgroundAssetValues.set(field.value, {
            widthPercent: field.dataset.widthPercent || '',
            heightPercent: field.dataset.heightPercent || '',
            positionXPercent: field.dataset.positionXPercent || '',
            positionYPercent: field.dataset.positionYPercent || '',
            opacity: field.dataset.opacity || '',
        });
    });

    form.querySelectorAll('[data-theme-background-attr-value]').forEach(function (field) {
        if (field instanceof HTMLOutputElement) {
            backgroundValueByAttr.set(field.dataset.themeBackgroundAttrValue || '', field);
        }
    });

    function serializeField(field) {
        if (field.disabled) {
            return '';
        }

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

    function syncPreviewCustomMenuStripe() {
        if (!(preview instanceof HTMLElement)) {
            return;
        }

        const enabled = customMenuStripeToggle instanceof HTMLInputElement
            && !customMenuStripeToggle.disabled
            && customMenuStripeToggle.checked;
        const preset = customMenuStripePresetSelect instanceof HTMLSelectElement && !customMenuStripePresetSelect.disabled
            ? customMenuStripePresetSelect.value
            : '';

        preview.dataset.customMenuStripeEnabled = enabled ? 'true' : 'false';
        preview.dataset.customMenuStripePreset = preset;
    }

    function backgroundTextureFields() {
        return Array.from(form.querySelectorAll('input[name="background_texture"]'));
    }

    function backgroundAssetFields() {
        return Array.from(form.querySelectorAll('input[name="theme_background_asset_uuid_v7"]'));
    }

    function selectedBackgroundTexture() {
        const checked = backgroundTextureFields().find(function (field) {
            return field instanceof HTMLInputElement && field.checked;
        });

        return checked instanceof HTMLInputElement ? checked.value : '';
    }

    function selectedBackgroundAssetField() {
        return backgroundAssetFields().find(function (field) {
            return field instanceof HTMLInputElement && field.checked;
        }) || null;
    }

    function selectedBackgroundAssetIsImage() {
        const field = selectedBackgroundAssetField();

        return field instanceof HTMLInputElement
            && field.dataset.themeBackgroundAssetOption === 'asset'
            && Boolean(field.dataset.previewUrl);
    }

    function setBackgroundAttributeFieldsEnabled(enabled) {
        [
            backgroundWidthInput,
            backgroundHeightInput,
            backgroundPositionXInput,
            backgroundPositionYInput,
            backgroundOpacityInput,
        ].forEach(function (field) {
            if (field instanceof HTMLInputElement) {
                field.disabled = !enabled;

                if (!enabled) {
                    field.value = '';
                }
            }
        });

        syncBackgroundAttributeValueLabels();
    }

    function syncBackgroundAttributeValueLabels() {
        [
            ['width', backgroundWidthInput],
            ['height', backgroundHeightInput],
            ['position-x', backgroundPositionXInput],
            ['position-y', backgroundPositionYInput],
            ['opacity', backgroundOpacityInput],
        ].forEach(function (entry) {
            const output = backgroundValueByAttr.get(entry[0]);
            const field = entry[1];

            if (!(output instanceof HTMLOutputElement)) {
                return;
            }

            const value = field instanceof HTMLInputElement && field.value !== ''
                ? field.value
                : '0';

            output.value = `${value}%`;
            output.textContent = `${value}%`;
        });
    }

    function syncLinkedBackgroundDimensions(changedField) {
        if (
            !(backgroundLinkDimensionsInput instanceof HTMLInputElement)
            || !backgroundLinkDimensionsInput.checked
        ) {
            return;
        }

        if (changedField === backgroundWidthInput && backgroundHeightInput instanceof HTMLInputElement) {
            backgroundHeightInput.value = backgroundWidthInput.value;
        }

        if (changedField === backgroundHeightInput && backgroundWidthInput instanceof HTMLInputElement) {
            backgroundWidthInput.value = backgroundHeightInput.value;
        }
    }

    function syncBackgroundAttributeFieldsFromSelection() {
        const field = selectedBackgroundAssetField();

        if (!(field instanceof HTMLInputElement) || field.dataset.themeBackgroundAssetOption !== 'asset') {
            setBackgroundAttributeFieldsEnabled(false);
            syncBackgroundPresetFormState();
            return;
        }

        setBackgroundAttributeFieldsEnabled(true);

        if (backgroundWidthInput instanceof HTMLInputElement) {
            backgroundWidthInput.value = field.dataset.widthPercent || '100';
        }

        if (backgroundHeightInput instanceof HTMLInputElement) {
            backgroundHeightInput.value = field.dataset.heightPercent || '100';
        }

        if (backgroundPositionXInput instanceof HTMLInputElement) {
            backgroundPositionXInput.value = field.dataset.positionXPercent || '50';
        }

        if (backgroundPositionYInput instanceof HTMLInputElement) {
            backgroundPositionYInput.value = field.dataset.positionYPercent || '50';
        }

        if (backgroundOpacityInput instanceof HTMLInputElement) {
            backgroundOpacityInput.value = field.dataset.opacity || '100';
        }

        if (
            backgroundLinkDimensionsInput instanceof HTMLInputElement
            && backgroundWidthInput instanceof HTMLInputElement
            && backgroundHeightInput instanceof HTMLInputElement
        ) {
            backgroundLinkDimensionsInput.checked = backgroundWidthInput.value === backgroundHeightInput.value;
        }

        syncBackgroundAttributeValueLabels();
        syncBackgroundPresetFormState();
    }

    function syncSelectedBackgroundAssetDataset() {
        const field = selectedBackgroundAssetField();

        if (!(field instanceof HTMLInputElement) || field.dataset.themeBackgroundAssetOption !== 'asset') {
            return;
        }

        if (backgroundWidthInput instanceof HTMLInputElement) {
            field.dataset.widthPercent = backgroundWidthInput.value || '100';
        }

        if (backgroundHeightInput instanceof HTMLInputElement) {
            field.dataset.heightPercent = backgroundHeightInput.value || '100';
        }

        if (backgroundPositionXInput instanceof HTMLInputElement) {
            field.dataset.positionXPercent = backgroundPositionXInput.value || '50';
        }

        if (backgroundPositionYInput instanceof HTMLInputElement) {
            field.dataset.positionYPercent = backgroundPositionYInput.value || '50';
        }

        if (backgroundOpacityInput instanceof HTMLInputElement) {
            field.dataset.opacity = backgroundOpacityInput.value || '100';
        }
    }

    function restoreBackgroundAssetDatasets() {
        backgroundAssetFields().forEach(function (field) {
            if (!(field instanceof HTMLInputElement)) {
                return;
            }

            const initialValue = initialBackgroundAssetValues.get(field.value);
            if (!initialValue) {
                return;
            }

            field.dataset.widthPercent = initialValue.widthPercent;
            field.dataset.heightPercent = initialValue.heightPercent;
            field.dataset.positionXPercent = initialValue.positionXPercent;
            field.dataset.positionYPercent = initialValue.positionYPercent;
            field.dataset.opacity = initialValue.opacity;
        });
    }

    function syncBackgroundPresetFormState() {
        const field = selectedBackgroundAssetField();
        const hasAsset = field instanceof HTMLInputElement && field.dataset.themeBackgroundAssetOption === 'asset';

        if (backgroundPresetSourceInput instanceof HTMLInputElement) {
            backgroundPresetSourceInput.value = hasAsset ? field.value : '';
        }

        if (backgroundPresetWidthInput instanceof HTMLInputElement && backgroundWidthInput instanceof HTMLInputElement) {
            backgroundPresetWidthInput.value = backgroundWidthInput.value || '100';
        }

        if (backgroundPresetHeightInput instanceof HTMLInputElement && backgroundHeightInput instanceof HTMLInputElement) {
            backgroundPresetHeightInput.value = backgroundHeightInput.value || '100';
        }

        if (backgroundPresetPositionXInput instanceof HTMLInputElement && backgroundPositionXInput instanceof HTMLInputElement) {
            backgroundPresetPositionXInput.value = backgroundPositionXInput.value || '50';
        }

        if (backgroundPresetPositionYInput instanceof HTMLInputElement && backgroundPositionYInput instanceof HTMLInputElement) {
            backgroundPresetPositionYInput.value = backgroundPositionYInput.value || '50';
        }

        if (backgroundPresetOpacityInput instanceof HTMLInputElement && backgroundOpacityInput instanceof HTMLInputElement) {
            backgroundPresetOpacityInput.value = backgroundOpacityInput.value || '100';
        }

        if (backgroundPresetLabelInput instanceof HTMLInputElement) {
            backgroundPresetLabelInput.disabled = !hasAsset;
        }

        if (backgroundPresetSubmit instanceof HTMLButtonElement) {
            backgroundPresetSubmit.disabled = !hasAsset;
        }
    }

    function applyBackgroundPreview() {
        if (!(body instanceof HTMLBodyElement)) {
            return;
        }

        const texture = selectedBackgroundTexture();
        const field = selectedBackgroundAssetField();
        const hasImage = field instanceof HTMLInputElement
            && field.dataset.themeBackgroundAssetOption === 'asset'
            && Boolean(field.dataset.previewUrl);

        body.dataset.backgroundTexture = texture;
        body.dataset.themeBackgroundTexture = texture;
        body.dataset.backgroundSource = hasImage
            ? (texture ? 'theme' : 'image')
            : (texture ? 'texture' : 'none');
        body.dataset.backgroundImage = hasImage ? 'true' : 'false';
        body.dataset.themeEditorBackgroundPreview = hasImage ? 'true' : 'false';

        if (!hasImage) {
            body.style.removeProperty('--site-background-image');
            body.style.removeProperty('--site-background-image-size');
            body.style.removeProperty('--site-background-image-position');
            body.style.removeProperty('--site-background-image-opacity');
            return;
        }

        const previewUrl = field.dataset.previewUrl || '';
        const width = backgroundWidthInput instanceof HTMLInputElement && backgroundWidthInput.value !== ''
            ? backgroundWidthInput.value
            : (field.dataset.widthPercent || '100');
        const height = backgroundHeightInput instanceof HTMLInputElement && backgroundHeightInput.value !== ''
            ? backgroundHeightInput.value
            : (field.dataset.heightPercent || '100');
        const positionX = backgroundPositionXInput instanceof HTMLInputElement && backgroundPositionXInput.value !== ''
            ? backgroundPositionXInput.value
            : (field.dataset.positionXPercent || '50');
        const positionY = backgroundPositionYInput instanceof HTMLInputElement && backgroundPositionYInput.value !== ''
            ? backgroundPositionYInput.value
            : (field.dataset.positionYPercent || '50');
        const opacity = backgroundOpacityInput instanceof HTMLInputElement && backgroundOpacityInput.value !== ''
            ? backgroundOpacityInput.value
            : (field.dataset.opacity || '100');

        body.style.setProperty('--site-background-image', "url('" + previewUrl.replace(/'/g, "\\'") + "')");
        body.style.setProperty('--site-background-image-size', `${width}% ${height}%`);
        body.style.setProperty('--site-background-image-position', `${positionX}% ${positionY}%`);
        body.style.setProperty('--site-background-image-opacity', `${Math.max(0, Math.min(100, Number.parseFloat(opacity) || 0)) / 100}`);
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
        syncPreviewCustomMenuStripe();
        syncBackgroundAttributeFieldsFromSelection();
        applyBackgroundPreview();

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

    if (customMenuStripeToggle instanceof HTMLInputElement) {
        customMenuStripeToggle.addEventListener('change', syncPreviewCustomMenuStripe);
    }

    if (customMenuStripePresetSelect instanceof HTMLSelectElement) {
        customMenuStripePresetSelect.addEventListener('change', syncPreviewCustomMenuStripe);
        customMenuStripePresetSelect.addEventListener('input', syncPreviewCustomMenuStripe);
    }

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

    backgroundTextureFields().forEach(function (field) {
        field.addEventListener('change', applyBackgroundPreview);
    });

    backgroundAssetFields().forEach(function (field) {
        field.addEventListener('change', function () {
            syncBackgroundAttributeFieldsFromSelection();
            applyBackgroundPreview();
        });
    });

    [
        backgroundWidthInput,
        backgroundHeightInput,
        backgroundPositionXInput,
        backgroundPositionYInput,
        backgroundOpacityInput,
    ].forEach(function (field) {
        if (!(field instanceof HTMLInputElement)) {
            return;
        }

        field.addEventListener('input', function () {
            syncLinkedBackgroundDimensions(field);
            syncSelectedBackgroundAssetDataset();
            syncBackgroundAttributeValueLabels();
            syncBackgroundPresetFormState();
            applyBackgroundPreview();
        });

        field.addEventListener('change', function () {
            syncLinkedBackgroundDimensions(field);
            syncSelectedBackgroundAssetDataset();
            syncBackgroundAttributeValueLabels();
            syncBackgroundPresetFormState();
            applyBackgroundPreview();
        });
    });

    if (backgroundLinkDimensionsInput instanceof HTMLInputElement) {
        backgroundLinkDimensionsInput.addEventListener('change', function () {
            if (
                !backgroundLinkDimensionsInput.checked
                || !(backgroundWidthInput instanceof HTMLInputElement)
                || !(backgroundHeightInput instanceof HTMLInputElement)
            ) {
                return;
            }

            backgroundHeightInput.value = backgroundWidthInput.value;
            syncSelectedBackgroundAssetDataset();
            syncBackgroundAttributeValueLabels();
            syncBackgroundPresetFormState();
            applyBackgroundPreview();
            syncActionState();
        });
    }

    if (backgroundAssetGrid instanceof HTMLElement) {
        backgroundAssetGrid.addEventListener('click', function (event) {
            const deleteButton = event.target.closest('[data-theme-background-asset-delete]');

            if (!(deleteButton instanceof HTMLButtonElement)) {
                return;
            }

            event.preventDefault();
            event.stopPropagation();

            const deleteUrl = deleteButton.dataset.deleteUrl || '';
            const assetLabel = deleteButton.dataset.assetLabel || 'this background image';

            if (!deleteUrl || !window.confirm('Delete ' + assetLabel + '?')) {
                return;
            }

            deleteButton.disabled = true;

            fetch(deleteUrl, {
                method: 'DELETE',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
            })
                .then(function (response) {
                    return response.json().catch(function () {
                        return {};
                    }).then(function (payload) {
                        if (!response.ok) {
                            throw new Error(payload && payload.message ? payload.message : 'Could not delete the background image.');
                        }

                        return payload;
                    });
                })
                .then(function () {
                    const card = deleteButton.closest('[data-theme-background-asset-card]');
                    const radio = card ? card.querySelector('input[name="theme_background_asset_uuid_v7"]') : null;
                    const noneOption = form.querySelector('input[name="theme_background_asset_uuid_v7"][value=""]');

                    if (radio instanceof HTMLInputElement && radio.checked && noneOption instanceof HTMLInputElement) {
                        noneOption.checked = true;
                    }

                    if (card instanceof HTMLElement) {
                        card.remove();
                    }

                    syncBackgroundAttributeFieldsFromSelection();
                    syncBackgroundPresetFormState();
                    applyBackgroundPreview();
                    syncActionState();
                })
                .catch(function (error) {
                    deleteButton.disabled = false;
                    window.alert(error.message || 'Could not delete the background image.');
                });
        });
    }

    if (themeNameInput instanceof HTMLInputElement) {
        themeNameInput.addEventListener('input', syncPreviewName);
        themeNameInput.addEventListener('change', syncPreviewName);
    }

    if (radiusInput instanceof HTMLInputElement) {
        radiusInput.addEventListener('input', syncPreviewRadius);
        radiusInput.addEventListener('change', syncPreviewRadius);
    }

    if (customMenuStripeToggle instanceof HTMLInputElement) {
        customMenuStripeToggle.addEventListener('input', syncPreviewCustomMenuStripe);
        customMenuStripeToggle.addEventListener('change', syncPreviewCustomMenuStripe);
    }

    if (resetButton instanceof HTMLButtonElement) {
        resetButton.addEventListener('click', function () {
            if (!isDirty() || isSubmitting) {
                syncActionState();
                return;
            }

            form.reset();
            restoreBackgroundAssetDatasets();
            syncBackgroundAttributeFieldsFromSelection();
            syncBackgroundPresetFormState();
            applyBackgroundPreview();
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
    syncBackgroundPresetFormState();
    syncActionState();
})();
