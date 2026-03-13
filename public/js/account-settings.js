(function () {
    const form = document.querySelector('[data-account-settings-form]');
    const saveButton = document.querySelector('[data-account-save-button]');
    const themeSelect = document.querySelector('[data-theme-preference-select]');
    const textureSelect = document.querySelector('[data-account-background-texture-select]');
    const backgroundStatus = document.querySelector('[data-account-background-status]');
    const themeStatus = document.querySelector('[data-account-theme-status]');
    const body = document.body;

    if (!form || !saveButton || !themeSelect || !body) {
        return;
    }

    const csrfToken = getCsrfToken();
    let savedSnapshot = serializeSavableFields();
    let isSubmitting = false;
    let themeRequestInFlight = false;
    let backgroundRequestInFlight = false;
    let saveButtonSyncTimer = null;

    function getCsrfToken() {
        const metaToken = document.querySelector('meta[name="csrf-token"]');
        if (metaToken && metaToken.content) {
            return metaToken.content;
        }

        const inputToken = form.querySelector('input[name="_token"]');
        return inputToken ? inputToken.value : '';
    }

    function backgroundRadios() {
        return Array.from(form.querySelectorAll('input[name="background_source"]'));
    }

    function currentBackgroundSource() {
        const checked = backgroundRadios().find(function (field) {
            return field.checked;
        });

        return checked ? checked.value : 'none';
    }

    function selectedBackgroundImageId() {
        const checked = Array.from(form.querySelectorAll('input[name="background_image_id"]')).find(function (field) {
            return field.checked;
        });

        return checked ? checked.value : '';
    }

    function setStatus(element, message) {
        if (element) {
            element.textContent = message;
        }
    }

    function scheduleSaveButtonStateSync() {
        if (saveButtonSyncTimer !== null) {
            window.clearTimeout(saveButtonSyncTimer);
        }

        saveButtonSyncTimer = window.setTimeout(function () {
            saveButtonSyncTimer = null;
            updateSaveButtonState();
        }, 0);
    }

    function updateSaveButtonState() {
        const isDirty = JSON.stringify(savedSnapshot) !== JSON.stringify(serializeSavableFields());
        saveButton.disabled = isSubmitting || themeRequestInFlight || backgroundRequestInFlight || !isDirty;
    }

    function serializeSavableFields() {
        const fields = {};
        const elements = Array.from(form.elements || []);

        elements.forEach(function (element) {
            if (!element || !element.name || element.disabled || element.name === '_token' || element.name === '_method') {
                return;
            }

            if (element.name === 'theme_preference') {
                return;
            }

            if (element.name === 'background_texture_slug') {
                return;
            }

            if (element.name === 'background_source') {
                if (currentBackgroundSource() === 'image') {
                    fields.background_source = 'image';
                }
                return;
            }

            if (element.name === 'background_image_id') {
                if (currentBackgroundSource() === 'image' && !Object.prototype.hasOwnProperty.call(fields, 'background_image_id')) {
                    fields.background_image_id = selectedBackgroundImageId();
                }
                return;
            }

            if (element.type === 'file') {
                fields[element.name] = element.files && element.files.length > 0
                    ? Array.from(element.files).map(function (file) {
                        return file.name + ':' + String(file.size);
                    })
                    : [];
                return;
            }

            if (element.type === 'radio') {
                if (!Object.prototype.hasOwnProperty.call(fields, element.name)) {
                    const checked = elements.filter(function (field) {
                        return field && field.name === element.name && field.type === 'radio' && field.checked;
                    })[0];
                    fields[element.name] = checked ? checked.value : '';
                }
                return;
            }

            if (element.type === 'checkbox') {
                if (!Object.prototype.hasOwnProperty.call(fields, element.name)) {
                    fields[element.name] = elements
                        .filter(function (field) {
                            return field && field.name === element.name && field.type === 'checkbox' && field.checked;
                        })
                        .map(function (checkbox) {
                            return checkbox.value;
                        })
                        .sort();
                }
                return;
            }

            fields[element.name] = element.value;
        });

        return fields;
    }

    function applyBackgroundPayload(payload) {
        if (!payload || typeof payload !== 'object') {
            return;
        }

        const backgroundImageUrl = payload.background_image_url || '';
        const backgroundTexture = payload.background_texture || '';
        const backgroundSource = payload.background_source || 'none';
        const themeBackgroundTexture = payload.theme_background_texture || '';

        backgroundRadios().forEach(function (radio) {
            radio.checked = radio.value === backgroundSource;
        });

        if (textureSelect && typeof payload.background_texture_slug === 'string') {
            textureSelect.value = payload.background_texture_slug;
        }

        body.dataset.backgroundSource = backgroundSource;
        body.dataset.backgroundImage = backgroundImageUrl ? 'true' : 'false';
        body.dataset.backgroundTexture = backgroundTexture;
        body.dataset.themeBackgroundTexture = themeBackgroundTexture;

        if (backgroundImageUrl) {
            body.style.setProperty('--site-background-image', "url('" + backgroundImageUrl.replace(/'/g, "\\'") + "')");
        } else {
            body.style.removeProperty('--site-background-image');
        }
    }

    function applyThemePayload(payload, fallbackTheme) {
        const appliedTheme = payload && payload.theme_preference ? payload.theme_preference : fallbackTheme;
        document.documentElement.setAttribute('data-theme', appliedTheme);
        themeSelect.dataset.currentTheme = appliedTheme;
        themeSelect.value = appliedTheme;
        applyBackgroundPayload(payload);
    }

    function requestJson(url, payload, defaultMessage) {
        const bodyPayload = new URLSearchParams();
        bodyPayload.set('_method', 'PUT');

        Object.entries(payload || {}).forEach(function ([key, value]) {
            bodyPayload.set(key, value == null ? '' : String(value));
        });

        return fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: bodyPayload.toString(),
        }).then(function (response) {
            return response.text().then(function (text) {
                let parsed = {};

                if (text) {
                    try {
                        parsed = JSON.parse(text);
                    } catch (_error) {
                        parsed = {};
                    }
                }

                if (!response.ok) {
                    throw new Error(parsed && parsed.message ? parsed.message : defaultMessage);
                }

                return parsed;
            });
        });
    }

    function syncSavedSnapshot() {
        savedSnapshot = serializeSavableFields();
        updateSaveButtonState();
    }

    function autoSaveTheme() {
        const nextTheme = themeSelect.value;
        const previousTheme = themeSelect.dataset.currentTheme || document.documentElement.getAttribute('data-theme') || '';

        themeRequestInFlight = true;
        themeSelect.disabled = true;
        updateSaveButtonState();
        setStatus(themeStatus, 'Applying theme...');

        return requestJson(themeSelect.dataset.themeUpdateUrl || '', {
            theme_preference: nextTheme,
        }, 'Could not update theme.')
            .then(function (payload) {
                applyThemePayload(payload, nextTheme);
                syncSavedSnapshot();
                setStatus(themeStatus, 'Theme updated.');
            })
            .catch(function (error) {
                themeSelect.value = previousTheme;
                document.documentElement.setAttribute('data-theme', previousTheme);
                setStatus(themeStatus, error.message || 'Could not update theme.');
            })
            .finally(function () {
                themeRequestInFlight = false;
                themeSelect.disabled = false;
                updateSaveButtonState();
            });
    }

    function autoSaveBackgroundPreference(source, textureSlug) {
        if (!textureSelect) {
            return Promise.resolve();
        }

        backgroundRequestInFlight = true;
        updateSaveButtonState();
        setStatus(backgroundStatus, source === 'texture' ? 'Applying background texture...' : 'Theme background restored.');

        return requestJson(textureSelect.dataset.backgroundUpdateUrl || '', {
            background_source: source,
            background_texture_slug: textureSlug || '',
        }, 'Could not update background.')
            .then(function (payload) {
                applyBackgroundPayload(payload);
                syncSavedSnapshot();
                setStatus(backgroundStatus, source === 'texture' ? 'Background texture updated.' : 'Theme background restored.');
            })
            .catch(function (error) {
                setStatus(backgroundStatus, error.message || 'Could not update background.');
            })
            .finally(function () {
                backgroundRequestInFlight = false;
                updateSaveButtonState();
            });
    }

    form.addEventListener('change', function (event) {
        const target = event.target;
        if (!(target instanceof HTMLElement)) {
            return;
        }

        if (target === themeSelect) {
            autoSaveTheme();
            return;
        }

        if (target === textureSelect) {
            if (!textureSelect.value) {
                setStatus(backgroundStatus, 'Choose a background texture to apply it.');
                scheduleSaveButtonStateSync();
                return;
            }

            const textureRadio = form.querySelector('input[name="background_source"][value="texture"]');
            if (textureRadio) {
                textureRadio.checked = true;
            }

            autoSaveBackgroundPreference('texture', textureSelect.value);
            return;
        }

        if (target.matches('input[name="background_source"]')) {
            const source = currentBackgroundSource();
            if (source === 'none') {
                autoSaveBackgroundPreference('none', '');
                return;
            }

            if (source === 'texture') {
                if (textureSelect && textureSelect.value) {
                    autoSaveBackgroundPreference('texture', textureSelect.value);
                } else {
                    setStatus(backgroundStatus, 'Choose a background texture to apply it.');
                }
                return;
            }

            setStatus(backgroundStatus, '');
            scheduleSaveButtonStateSync();
            return;
        }

        if (target.matches('[data-account-background-image-option]')) {
            const imageRadio = form.querySelector('input[name="background_source"][value="image"]');
            if (imageRadio) {
                imageRadio.checked = true;
            }
            setStatus(backgroundStatus, '');
            scheduleSaveButtonStateSync();
            return;
        }

        scheduleSaveButtonStateSync();
    }, true);

    form.addEventListener('input', function (event) {
        const target = event.target;
        if (!(target instanceof HTMLElement)) {
            return;
        }

        if (target === themeSelect || target === textureSelect) {
            return;
        }

        scheduleSaveButtonStateSync();
    }, true);

    form.addEventListener('submit', function (event) {
        if (JSON.stringify(savedSnapshot) === JSON.stringify(serializeSavableFields())) {
            event.preventDefault();
            updateSaveButtonState();
            return;
        }

        isSubmitting = true;
        saveButton.disabled = true;
    });

    window.addEventListener('pageshow', updateSaveButtonState);
    window.setInterval(updateSaveButtonState, 250);
    updateSaveButtonState();
})();
