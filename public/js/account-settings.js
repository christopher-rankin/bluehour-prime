(function () {
    const form = document.querySelector('[data-account-settings-form]');
    const saveButton = document.querySelector('[data-account-save-button]');
    const themeSelect = document.querySelector('[data-theme-preference-select]');
    const backgroundStatus = document.querySelector('[data-account-background-status]');
    const themeStatus = document.querySelector('[data-account-theme-status]');
    const gallerySelect = document.querySelector('[data-account-background-gallery-select]');
    const imageBrowser = document.querySelector('[data-account-background-image-browser]');
    const backgroundGalleryUuidInput = document.querySelector('[data-account-background-gallery-uuid-input]');
    const backgroundImageUuidInput = document.querySelector('[data-account-background-image-uuid-input]');
    const body = document.body;

    if (!form || !saveButton || !themeSelect || !body) {
        return;
    }

    const csrfToken = getCsrfToken();
    let savedSnapshot = serializeSavableFields();
    let isSubmitting = false;
    let themeRequestInFlight = false;
    let backgroundRequestInFlight = false;
    let galleryImagesRequestInFlight = false;
    let saveButtonSyncTimer = null;
    const imagePreloadCache = new Map();

    function getCsrfToken() {
        const metaToken = document.querySelector('meta[name="csrf-token"]');
        if (metaToken && metaToken.content) {
            return metaToken.content;
        }

        const inputToken = form.querySelector('input[name="_token"]');
        return inputToken ? inputToken.value : '';
    }

    function backgroundSourceRadios() {
        return Array.from(form.querySelectorAll('input[name="background_source"]'));
    }

    function currentBackgroundSource() {
        const checked = backgroundSourceRadios().find(function (field) {
            return field.checked;
        });

        return checked ? checked.value : 'none';
    }

    function backgroundTextureOptions() {
        return Array.from(form.querySelectorAll('[data-account-background-texture-option]'));
    }

    function selectedBackgroundTextureSlug() {
        const checked = backgroundTextureOptions().find(function (field) {
            return field.checked;
        });

        return checked ? checked.value : '';
    }

    function selectedBackgroundImageId() {
        const checked = Array.from(form.querySelectorAll('[data-account-background-image-option]')).find(function (field) {
            return field.checked;
        });

        return checked ? checked.value : '';
    }

    function selectedBackgroundImageUuid() {
        const checked = Array.from(form.querySelectorAll('[data-account-background-image-option]')).find(function (field) {
            return field.checked;
        });

        return checked && checked.dataset.imageUuidV7 ? checked.dataset.imageUuidV7 : '';
    }

    function selectedBackgroundGalleryUuid() {
        const selectedOption = gallerySelect?.selectedOptions?.[0];

        return selectedOption && selectedOption.dataset.galleryUuidV7 ? selectedOption.dataset.galleryUuidV7 : '';
    }

    function syncBackgroundUuidFields() {
        if (backgroundGalleryUuidInput) {
            backgroundGalleryUuidInput.value = currentBackgroundSource() === 'image'
                ? selectedBackgroundGalleryUuid()
                : '';
        }

        if (backgroundImageUuidInput) {
            backgroundImageUuidInput.value = currentBackgroundSource() === 'image'
                ? selectedBackgroundImageUuid()
                : '';
        }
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
        saveButton.disabled = isSubmitting
            || themeRequestInFlight
            || backgroundRequestInFlight
            || galleryImagesRequestInFlight
            || !isDirty;
    }

    function serializeSavableFields() {
        const fields = {};
        const elements = Array.from(form.elements || []);

        elements.forEach(function (element) {
            if (!element || !element.name || element.disabled || element.name === '_token' || element.name === '_method') {
                return;
            }

            if (element.name === 'theme_preference' || element.name === 'background_texture_slug' || element.name === 'background_gallery_id') {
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
                    const checked = elements.find(function (field) {
                        return field && field.name === element.name && field.type === 'radio' && field.checked;
                    });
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

    function syncSavedSnapshot() {
        savedSnapshot = serializeSavableFields();
        updateSaveButtonState();
    }

    function setBackgroundSource(source) {
        backgroundSourceRadios().forEach(function (radio) {
            radio.checked = radio.value === source;
        });
    }

    function applyBackgroundPayload(payload) {
        if (!payload || typeof payload !== 'object') {
            return;
        }

        const backgroundImageUrl = payload.background_image_url || '';
        const backgroundTexture = payload.background_texture || '';
        const backgroundSource = payload.background_source || 'none';
        const themeBackgroundTexture = payload.theme_background_texture || '';

        setBackgroundSource(backgroundSource);

        if (typeof payload.background_texture_slug === 'string') {
            backgroundTextureOptions().forEach(function (field) {
                field.checked = field.value === payload.background_texture_slug;
            });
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

    function preloadImageSource(url) {
        if (!url) {
            return Promise.resolve();
        }

        if (imagePreloadCache.has(url)) {
            return imagePreloadCache.get(url);
        }

        const preloadPromise = new Promise(function (resolve) {
            const preloadImage = new Image();

            const finalize = function () {
                if (typeof preloadImage.decode === 'function') {
                    preloadImage.decode().catch(function () {}).finally(resolve);
                    return;
                }

                resolve();
            };

            preloadImage.addEventListener('load', finalize, { once: true });
            preloadImage.addEventListener('error', resolve, { once: true });
            preloadImage.src = url;

            if (preloadImage.complete) {
                finalize();
            }
        });

        imagePreloadCache.set(url, preloadPromise);

        return preloadPromise;
    }

    function themeAssetPreloadTasks(payload) {
        if (!payload || typeof payload !== 'object') {
            return [];
        }

        const themeAssets = payload.theme_assets && typeof payload.theme_assets === 'object'
            ? payload.theme_assets
            : {};
        const urls = [
            themeAssets.header_logo_url,
            themeAssets.archive_placeholder_logo_url,
            payload.background_image_url,
        ].filter(Boolean);

        return Array.from(new Set(urls)).map(preloadImageSource);
    }

    function applyThemePayload(payload, fallbackThemeIdentifier) {
        const appliedThemeIdentifier = payload && payload.theme_preference
            ? payload.theme_preference
            : fallbackThemeIdentifier;
        const appliedThemeKey = payload && payload.theme_key
            ? payload.theme_key
            : (themeSelect.dataset.currentThemeKey || document.documentElement.getAttribute('data-theme') || '');
        const appliedCustomMenuStripeEnabled = payload && Object.prototype.hasOwnProperty.call(payload, 'theme_custom_menu_stripe_enabled')
            ? (payload.theme_custom_menu_stripe_enabled ? 'true' : 'false')
            : (document.documentElement.getAttribute('data-theme-custom-menu-stripe-enabled') || 'false');
        const appliedCustomMenuStripePreset = payload && Object.prototype.hasOwnProperty.call(payload, 'theme_custom_menu_stripe_preset')
            ? (payload.theme_custom_menu_stripe_preset || '')
            : (document.documentElement.getAttribute('data-theme-custom-menu-stripe-preset') || '');

        document.documentElement.setAttribute('data-theme', appliedThemeKey);
        document.documentElement.setAttribute('data-theme-custom-menu-stripe-enabled', appliedCustomMenuStripeEnabled);
        document.documentElement.setAttribute('data-theme-custom-menu-stripe-preset', appliedCustomMenuStripePreset);
        themeSelect.dataset.currentTheme = appliedThemeIdentifier;
        themeSelect.dataset.currentThemeKey = appliedThemeKey;
        themeSelect.value = appliedThemeIdentifier;
        applyThemeAssets(payload && payload.theme_assets ? payload.theme_assets : null);
        applyBackgroundPayload(payload);
        themeAssetPreloadTasks(payload);

        return Promise.resolve();
    }

    function applyThemeAssets(themeAssets) {
        if (!themeAssets || typeof themeAssets !== 'object') {
            return;
        }

        const headerLogo = document.querySelector('.header-logo-image');
        if (headerLogo && themeAssets.header_logo_url) {
            transitionImageSource(headerLogo, themeAssets.header_logo_url);
        }

        const archivePlaceholderLogos = Array.from(document.querySelectorAll('.archive-ghost-thumb-logo'));
        archivePlaceholderLogos.forEach(function (image) {
            if (themeAssets.archive_placeholder_logo_url) {
                transitionImageSource(image, themeAssets.archive_placeholder_logo_url);
            }
        });

        const faviconLink = document.querySelector('link[rel="icon"][sizes="any"]');
        if (faviconLink && themeAssets.favicon_url) {
            faviconLink.href = themeAssets.favicon_url;
            if (themeAssets.favicon_mime_type) {
                faviconLink.type = themeAssets.favicon_mime_type;
            }
        }

        const favicon32Link = document.querySelector('link[rel="icon"][sizes="32x32"]');
        if (favicon32Link && themeAssets.favicon_32_url) {
            favicon32Link.href = themeAssets.favicon_32_url;
            if (themeAssets.favicon_32_mime_type) {
                favicon32Link.type = themeAssets.favicon_32_mime_type;
            }
        }

        const appleTouchIconLink = document.querySelector('link[rel="apple-touch-icon"][sizes="180x180"]');
        if (appleTouchIconLink && themeAssets.apple_touch_icon_url) {
            appleTouchIconLink.href = themeAssets.apple_touch_icon_url;
        }
    }

    function transitionImageSource(image, nextSrc) {
        if (!image || !nextSrc) {
            return Promise.resolve();
        }

        const currentSrc = image.currentSrc || image.src || '';
        if (currentSrc === nextSrc) {
            return Promise.resolve();
        }

        return preloadImageSource(nextSrc).finally(function () {
            image.classList.add('is-theme-logo-fading');

            window.setTimeout(function () {
                image.src = nextSrc;

                window.requestAnimationFrame(function () {
                    window.requestAnimationFrame(function () {
                        image.classList.remove('is-theme-logo-fading');
                    });
                });
            }, 120);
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
                    throw new Error(parsed && parsed.message ? parsed.message : defaultMessage);
                }

                return parsed;
            });
        });
    }

    function autoSaveTheme() {
        const nextTheme = themeSelect.value;
        const previousTheme = themeSelect.dataset.currentTheme || themeSelect.value || '';
        const previousThemeKey = themeSelect.dataset.currentThemeKey || document.documentElement.getAttribute('data-theme') || '';
        const previousCustomMenuStripeEnabled = document.documentElement.getAttribute('data-theme-custom-menu-stripe-enabled') || 'false';
        const previousCustomMenuStripePreset = document.documentElement.getAttribute('data-theme-custom-menu-stripe-preset') || '';
        const requestedThemeLabel = themeSelect.options[themeSelect.selectedIndex]?.textContent?.trim() || 'theme';

        themeRequestInFlight = true;
        themeSelect.disabled = true;
        updateSaveButtonState();
        setStatus(themeStatus, 'Applying theme...');

        return requestJson(themeSelect.dataset.themeUpdateUrl || '', {
            theme_preference: nextTheme,
        }, 'Could not update theme.')
            .then(function (payload) {
                return applyThemePayload(payload, nextTheme).then(function () {
                    syncSavedSnapshot();
                    const appliedThemeLabel = payload && payload.theme_label
                        ? payload.theme_label
                        : requestedThemeLabel;
                    setStatus(themeStatus, 'Applied ' + appliedThemeLabel + '.');
                });
            })
            .catch(function (error) {
                themeSelect.value = previousTheme;
                themeSelect.dataset.currentTheme = previousTheme;
                themeSelect.dataset.currentThemeKey = previousThemeKey;
                document.documentElement.setAttribute('data-theme', previousThemeKey);
                document.documentElement.setAttribute('data-theme-custom-menu-stripe-enabled', previousCustomMenuStripeEnabled);
                document.documentElement.setAttribute('data-theme-custom-menu-stripe-preset', previousCustomMenuStripePreset);
                setStatus(themeStatus, error.message || 'Could not update theme.');
            })
            .finally(function () {
                themeRequestInFlight = false;
                themeSelect.disabled = false;
                updateSaveButtonState();
            });
    }

    function autoSaveBackgroundPreference(source, textureSlug) {
        backgroundRequestInFlight = true;
        updateSaveButtonState();
        setStatus(backgroundStatus, source === 'texture' ? 'Applying background texture...' : 'Theme background restored.');

        return requestJson(backgroundTextureOptions()[0]?.dataset.backgroundUpdateUrl || '', {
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

    function loadBackgroundGalleryImages(selectedGalleryId, selectedImageId, selectedGalleryUuid, selectedImageUuid) {
        if (!gallerySelect || !imageBrowser) {
            return Promise.resolve();
        }

        if (!selectedGalleryId) {
            imageBrowser.innerHTML = '<p class="meta">Select an archive to load images you can use for the site background.</p>';
            scheduleSaveButtonStateSync();
            return Promise.resolve();
        }

        const requestUrl = new URL(gallerySelect.dataset.backgroundGalleryImagesUrl || '', window.location.origin);
        requestUrl.searchParams.set('gallery_id', String(selectedGalleryId));
        if (selectedGalleryUuid) {
            requestUrl.searchParams.set('gallery_uuid_v7', String(selectedGalleryUuid));
        }
        if (selectedImageId) {
            requestUrl.searchParams.set('selected_image_id', String(selectedImageId));
        }
        if (selectedImageUuid) {
            requestUrl.searchParams.set('selected_image_uuid_v7', String(selectedImageUuid));
        }

        galleryImagesRequestInFlight = true;
        updateSaveButtonState();
        setStatus(backgroundStatus, 'Loading archive images...');

        return fetch(requestUrl.toString(), {
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        })
            .then(function (response) {
                return response.json().then(function (payload) {
                    if (!response.ok) {
                        throw new Error(payload && payload.message ? payload.message : 'Could not load archive images.');
                    }
                    return payload;
                });
            })
            .then(function (payload) {
                imageBrowser.innerHTML = payload && typeof payload.html === 'string' ? payload.html : '';
                syncBackgroundUuidFields();
                setStatus(backgroundStatus, '');
                scheduleSaveButtonStateSync();
            })
            .catch(function (error) {
                setStatus(backgroundStatus, error.message || 'Could not load archive images.');
            })
            .finally(function () {
                galleryImagesRequestInFlight = false;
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

        if (target.matches('[data-account-background-texture-option]')) {
            const selectedTexture = selectedBackgroundTextureSlug();
            if (!selectedTexture) {
                setStatus(backgroundStatus, 'Choose a background texture to apply it.');
                scheduleSaveButtonStateSync();
                return;
            }

            setBackgroundSource('texture');
            autoSaveBackgroundPreference('texture', selectedTexture);
            return;
        }

        if (target === gallerySelect) {
            if (currentBackgroundSource() !== 'image') {
                setBackgroundSource('image');
            }

            loadBackgroundGalleryImages(gallerySelect.value, '', selectedBackgroundGalleryUuid(), '');
            return;
        }

        if (target.matches('input[name="background_source"]')) {
            const source = currentBackgroundSource();
            if (source === 'none') {
                autoSaveBackgroundPreference('none', '');
                return;
            }

            if (source === 'texture') {
                const selectedTexture = selectedBackgroundTextureSlug();
                if (selectedTexture) {
                    autoSaveBackgroundPreference('texture', selectedTexture);
                } else {
                    setStatus(backgroundStatus, 'Choose a background texture to apply it.');
                }
                return;
            }

            if (gallerySelect && gallerySelect.value) {
                loadBackgroundGalleryImages(
                    gallerySelect.value,
                    selectedBackgroundImageId(),
                    selectedBackgroundGalleryUuid(),
                    selectedBackgroundImageUuid()
                );
            } else {
                setStatus(backgroundStatus, 'Select an archive to choose a background image.');
                scheduleSaveButtonStateSync();
            }
            return;
        }

        if (target.matches('[data-account-background-image-option]')) {
            setBackgroundSource('image');
            syncBackgroundUuidFields();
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

        if (target === themeSelect || target.matches('[data-account-background-texture-option]')) {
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

        syncBackgroundUuidFields();
        isSubmitting = true;
        saveButton.disabled = true;
    });

    syncBackgroundUuidFields();
    savedSnapshot = serializeSavableFields();
    window.addEventListener('pageshow', updateSaveButtonState);
    window.setInterval(updateSaveButtonState, 250);
    updateSaveButtonState();
})();
