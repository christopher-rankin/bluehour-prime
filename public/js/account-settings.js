(function () {
    const form = document.querySelector('[data-account-settings-form]');
    const saveButton = document.querySelector('[data-account-save-button]');
    const themeSelect = document.querySelector('[data-theme-preference-select]');
    const textureSelect = document.querySelector('[data-account-background-texture-select]');
    const backgroundStatus = document.querySelector('[data-account-background-status]');
    const body = document.body;

    if (!form || !saveButton || !themeSelect) {
        return;
    }

    const themeStatus = document.querySelector('[data-account-theme-status]');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content
        || document.querySelector('input[name="_token"]')?.value
        || '';
    let savedSnapshot = serializeSavableFields(form);
    let isSubmitting = false;
    let themeRequestInFlight = false;
    let backgroundRequestInFlight = false;

    const backgroundRadios = function () {
        return Array.from(form.querySelectorAll('input[name="background_source"]'));
    };

    const backgroundImageOptions = function () {
        return Array.from(form.querySelectorAll('[data-account-background-image-option]'));
    };

    const currentBackgroundSource = function () {
        const checked = backgroundRadios().find(function (field) {
            return field.checked;
        });

        return checked ? checked.value : 'none';
    };

    const setStatus = function (element, message) {
        if (element) {
            element.textContent = message;
        }
    };

    const updateSaveButtonState = function () {
        const isDirty = !snapshotsMatch(savedSnapshot, serializeSavableFields(form));
        saveButton.disabled = isSubmitting || themeRequestInFlight || backgroundRequestInFlight || !isDirty;
    };

    const applyBackgroundPayload = function (payload) {
        if (!body || !payload || typeof payload !== 'object') {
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
    };

    const applyThemePayload = function (payload, fallbackTheme) {
        const appliedTheme = payload && payload.theme_preference ? payload.theme_preference : fallbackTheme;
        document.documentElement.setAttribute('data-theme', appliedTheme);
        themeSelect.dataset.currentTheme = appliedTheme;
        applyBackgroundPayload(payload);
    };

    const autoSaveBackgroundPreference = function (source, textureSlug) {
        if (!textureSelect) {
            return Promise.resolve();
        }

        backgroundRequestInFlight = true;
        updateSaveButtonState();
        setStatus(backgroundStatus, source === 'texture' ? 'Applying background texture...' : 'Resetting background...');

        return requestJson(textureSelect.dataset.backgroundUpdateUrl || '', {
            background_source: source,
            background_texture_slug: textureSlug || '',
        }, 'Could not update background.')
            .then(function (payload) {
                applyBackgroundPayload(payload);
                savedSnapshot = serializeSavableFields(form);
                setStatus(backgroundStatus, source === 'texture' ? 'Background texture updated.' : 'Theme background restored.');
            })
            .catch(function (error) {
                setStatus(backgroundStatus, error.message || 'Could not update background.');
            })
            .finally(function () {
                backgroundRequestInFlight = false;
                updateSaveButtonState();
            });
    };

    themeSelect.addEventListener('change', function () {
        const nextTheme = themeSelect.value;
        const previousTheme = themeSelect.dataset.currentTheme || document.documentElement.getAttribute('data-theme') || '';

        themeRequestInFlight = true;
        themeSelect.disabled = true;
        updateSaveButtonState();
        setStatus(themeStatus, 'Applying theme...');

        requestJson(themeSelect.dataset.themeUpdateUrl || '', {
            theme_preference: nextTheme,
        }, 'Could not update theme.')
            .then(function (payload) {
                applyThemePayload(payload, nextTheme);
                savedSnapshot = serializeSavableFields(form);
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
    });

    backgroundRadios().forEach(function (radio) {
        radio.addEventListener('change', function () {
            if (radio.value === 'none' && radio.checked) {
                autoSaveBackgroundPreference('none', '');
                return;
            }

            if (radio.value === 'texture' && radio.checked && textureSelect && textureSelect.value) {
                autoSaveBackgroundPreference('texture', textureSelect.value);
                return;
            }

            if (radio.value === 'texture' && radio.checked && textureSelect && !textureSelect.value) {
                setStatus(backgroundStatus, 'Choose a background texture to apply it.');
            }

            updateSaveButtonState();
        });
    });

    textureSelect?.addEventListener('change', function () {
        if (!textureSelect.value) {
            setStatus(backgroundStatus, 'Choose a background texture to apply it.');
            updateSaveButtonState();
            return;
        }

        const textureRadio = form.querySelector('input[name="background_source"][value="texture"]');
        if (textureRadio) {
            textureRadio.checked = true;
        }

        autoSaveBackgroundPreference('texture', textureSelect.value);
    });

    backgroundImageOptions().forEach(function (option) {
        option.addEventListener('change', function () {
            const imageRadio = form.querySelector('input[name="background_source"][value="image"]');
            if (imageRadio) {
                imageRadio.checked = true;
            }

            setStatus(backgroundStatus, '');
            updateSaveButtonState();
        });
    });

    form.addEventListener('input', function (event) {
        if (event.target === themeSelect || event.target === textureSelect) {
            return;
        }

        updateSaveButtonState();
    });

    form.addEventListener('change', function (event) {
        if (event.target === themeSelect || event.target === textureSelect) {
            return;
        }

        updateSaveButtonState();
    });

    form.addEventListener('submit', function (event) {
        if (snapshotsMatch(savedSnapshot, serializeSavableFields(form))) {
            event.preventDefault();
            updateSaveButtonState();
            return;
        }

        isSubmitting = true;
        saveButton.disabled = true;
    });

    updateSaveButtonState();

    function serializeSavableFields(currentForm) {
        const fields = {};
        const elements = Array.from(currentForm.elements || []);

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
                const source = currentBackgroundSource();
                fields.background_source = source === 'image' ? 'image' : 'none';
                return;
            }

            if (element.name === 'background_image_id') {
                if (currentBackgroundSource() !== 'image') {
                    return;
                }

                if (!Object.prototype.hasOwnProperty.call(fields, element.name)) {
                    const selected = elementsByName(currentForm, element.name).find(function (field) {
                        return field.type === 'radio' && field.checked;
                    });
                    fields[element.name] = selected ? selected.value : '';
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
                    const checked = elementsByName(currentForm, element.name).find(function (field) {
                        return field.type === 'radio' && field.checked;
                    });
                    fields[element.name] = checked ? checked.value : '';
                }
                return;
            }

            if (element.type === 'checkbox') {
                if (!Object.prototype.hasOwnProperty.call(fields, element.name)) {
                    fields[element.name] = elementsByName(currentForm, element.name)
                        .filter(function (field) {
                            return field.type === 'checkbox' && field.checked;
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

    function snapshotsMatch(firstSnapshot, secondSnapshot) {
        return JSON.stringify(firstSnapshot) === JSON.stringify(secondSnapshot);
    }

    function elementsByName(currentForm, fieldName) {
        return Array.from(currentForm.elements || []).filter(function (field) {
            return field && field.name === fieldName;
        });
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
                    const message = parsed && parsed.message ? parsed.message : defaultMessage;
                    throw new Error(message);
                }

                return parsed;
            });
        });
    }
})();
