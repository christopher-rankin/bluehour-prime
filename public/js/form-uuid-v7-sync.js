(function () {
    const forms = Array.from(document.querySelectorAll('[data-uuid-v7-sync-form]'));
    if (forms.length === 0) {
        return;
    }

    forms.forEach(function (form) {
        function syncUuidV7Fields() {
            form.querySelectorAll('input[data-generated-uuid-v7="true"]').forEach(function (field) {
                field.remove();
            });

            form.querySelectorAll('input[type="checkbox"][data-uuid-v7-name], input[type="radio"][data-uuid-v7-name]').forEach(function (field) {
                if (!field.checked) {
                    return;
                }

                const targetName = field.dataset.uuidV7Name;
                const targetValue = field.dataset.uuidV7Value;
                if (!targetName || !targetValue) {
                    return;
                }

                const hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = targetName;
                hidden.value = targetValue;
                hidden.dataset.generatedUuidV7 = 'true';
                form.appendChild(hidden);
            });

            form.querySelectorAll('select[data-uuid-v7-name]').forEach(function (field) {
                const selectedOption = field.selectedOptions && field.selectedOptions.length > 0
                    ? field.selectedOptions[0]
                    : null;
                const targetName = field.dataset.uuidV7Name;
                const targetValue = selectedOption && selectedOption.dataset.uuidV7
                    ? selectedOption.dataset.uuidV7
                    : '';

                if (!targetName || !targetValue) {
                    return;
                }

                const hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = targetName;
                hidden.value = targetValue;
                hidden.dataset.generatedUuidV7 = 'true';
                form.appendChild(hidden);
            });
        }

        form.addEventListener('change', syncUuidV7Fields);
        form.addEventListener('submit', syncUuidV7Fields);
        syncUuidV7Fields();
    });
})();
