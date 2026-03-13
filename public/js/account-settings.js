(function () {
    const form = document.querySelector('[data-account-settings-form]');
    const saveButton = document.querySelector('[data-account-save-button]');
    const themeSelect = document.querySelector('[data-theme-preference-select]');
    if (!form || !saveButton || !themeSelect) {
        return;
    }

    const status = document.querySelector('[data-account-theme-status]');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content
        || document.querySelector('input[name="_token"]')?.value
        || '';
    const initialSnapshot = serializeSavableFields(form);
    let isSubmitting = false;

    const setStatus = function (message) {
        if (status) {
            status.textContent = message;
        }
    };

    const updateSaveButtonState = function () {
        const isDirty = !snapshotsMatch(initialSnapshot, serializeSavableFields(form));
        saveButton.disabled = isSubmitting || !isDirty;
    };

    themeSelect.addEventListener('change', function () {
        const nextTheme = themeSelect.value;
        const previousTheme = themeSelect.dataset.currentTheme || document.documentElement.getAttribute('data-theme') || '';

        themeSelect.disabled = true;
        setStatus('Applying theme...');

        fetch(themeSelect.dataset.themeUpdateUrl || '', {
            method: 'PUT',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({
                theme_preference: nextTheme,
            }),
        })
            .then(function (response) {
                return response.json().then(function (payload) {
                    if (!response.ok) {
                        const message = payload && payload.message ? payload.message : 'Could not update theme.';
                        throw new Error(message);
                    }
                    return payload;
                });
            })
            .then(function (payload) {
                const appliedTheme = payload && payload.theme_preference ? payload.theme_preference : nextTheme;
                document.documentElement.setAttribute('data-theme', appliedTheme);
                themeSelect.dataset.currentTheme = appliedTheme;
                setStatus('Theme updated.');
            })
            .catch(function (error) {
                themeSelect.value = previousTheme;
                document.documentElement.setAttribute('data-theme', previousTheme);
                setStatus(error.message || 'Could not update theme.');
            })
            .finally(function () {
                themeSelect.disabled = false;
                updateSaveButtonState();
            });
    });

    form.addEventListener('input', function (event) {
        if (event.target === themeSelect) {
            return;
        }

        updateSaveButtonState();
    });

    form.addEventListener('change', function (event) {
        if (event.target === themeSelect) {
            return;
        }

        updateSaveButtonState();
    });

    form.addEventListener('submit', function (event) {
        if (snapshotsMatch(initialSnapshot, serializeSavableFields(form))) {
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
})();
