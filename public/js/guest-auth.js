(function () {
    function updateCsrfToken(token) {
        if (!token) {
            return;
        }

        const meta = document.querySelector('meta[name="csrf-token"]');
        if (meta) {
            meta.setAttribute('content', token);
        }

        document.querySelectorAll('input[name="_token"]').forEach(function (input) {
            input.value = token;
        });
    }

    function setSubmitDisabled(form, disabled) {
        form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach(function (button) {
            button.disabled = disabled;
        });
    }

    function bindGuestAuthForm(form) {
        if (!(form instanceof HTMLFormElement) || form.dataset.csrfRefreshBound === 'true') {
            return;
        }

        form.dataset.csrfRefreshBound = 'true';

        form.addEventListener('submit', function (event) {
            if (form.dataset.csrfRefreshInFlight === 'true') {
                return;
            }

            event.preventDefault();
            form.dataset.csrfRefreshInFlight = 'true';
            setSubmitDisabled(form, true);

            const refreshUrl = form.dataset.csrfRefreshUrl || '/csrf-token';

            fetch(refreshUrl, {
                method: 'GET',
                credentials: 'same-origin',
                cache: 'no-store',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            })
                .then(function (response) {
                    return response.json().catch(function () {
                        return {};
                    }).then(function (payload) {
                        if (!response.ok || !payload || typeof payload.csrf_token !== 'string' || payload.csrf_token === '') {
                            throw new Error('Could not refresh the login page.');
                        }

                        return payload;
                    });
                })
                .then(function (payload) {
                    updateCsrfToken(payload.csrf_token);
                    form.submit();
                })
                .catch(function () {
                    form.dataset.csrfRefreshInFlight = 'false';
                    setSubmitDisabled(form, false);
                    window.location.reload();
                });
        });
    }

    document.querySelectorAll('form[data-refresh-csrf-on-submit="true"]').forEach(bindGuestAuthForm);
})();
