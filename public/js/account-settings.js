(function () {
    const themeSelect = document.querySelector('[data-theme-preference-select]');
    if (!themeSelect) {
        return;
    }

    const status = document.querySelector('[data-account-theme-status]');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content
        || document.querySelector('input[name="_token"]')?.value
        || '';

    const setStatus = function (message) {
        if (status) {
            status.textContent = message;
        }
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
            });
    });
})();
