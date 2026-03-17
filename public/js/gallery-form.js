(function () {
    const form = document.querySelector('[data-gallery-form]');
    const saveButton = document.querySelector('[data-gallery-save-button]');
    const cancelButton = document.querySelector('[data-gallery-cancel-button]');

    if (!form || !saveButton) {
        return;
    }

    const isCreateMode = !form.querySelector('input[name="_method"][value="PUT"]');
    if (!isCreateMode) {
        return;
    }

    let savedSnapshot = serializeForm();
    let isSubmitting = false;
    let syncTimer = null;

    function scheduleSync() {
        if (syncTimer !== null) {
            window.clearTimeout(syncTimer);
        }

        syncTimer = window.setTimeout(function () {
            syncTimer = null;
            updateButtons();
        }, 0);
    }

    function serializeForm() {
        const fields = {};

        Array.from(form.elements || []).forEach(function (element) {
            if (!element || !element.name || element.disabled) {
                return;
            }

            if (element.name === '_token' || element.name === '_method') {
                return;
            }

            if (element.dataset.generatedUuidV7 === 'true') {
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
                    const checked = form.querySelector('input[type="radio"][name="' + CSS.escape(element.name) + '"]:checked');
                    fields[element.name] = checked ? checked.value : '';
                }
                return;
            }

            if (element.type === 'checkbox') {
                if (!Object.prototype.hasOwnProperty.call(fields, element.name)) {
                    fields[element.name] = Array.from(form.querySelectorAll('input[type="checkbox"][name="' + CSS.escape(element.name) + '"]:checked'))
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

    function isDirty() {
        return JSON.stringify(savedSnapshot) !== JSON.stringify(serializeForm());
    }

    function updateButtons() {
        const dirty = isDirty();
        saveButton.disabled = isSubmitting || !dirty;

        if (cancelButton) {
            cancelButton.disabled = isSubmitting || !dirty;
        }
    }

    form.addEventListener('input', scheduleSync, true);
    form.addEventListener('change', scheduleSync, true);
    form.addEventListener('reset', function () {
        window.setTimeout(function () {
            form.dispatchEvent(new Event('change', { bubbles: true }));
            updateButtons();
        }, 0);
    });

    form.addEventListener('submit', function (event) {
        if (!isDirty()) {
            event.preventDefault();
            updateButtons();
            return;
        }

        isSubmitting = true;
        updateButtons();
    });

    cancelButton?.addEventListener('click', function () {
        form.reset();
    });

    window.addEventListener('pageshow', updateButtons);
    updateButtons();
})();
