(function () {
    const config = window.BluehourSessionConfig || null;

    if (!config) {
        return;
    }

    const parsedTimeoutMinutes = Number.parseInt(String(config.timeoutMinutes || ''), 10);
    if (!Number.isFinite(parsedTimeoutMinutes) || parsedTimeoutMinutes < 1) {
        return;
    }

    let timeoutMs = parsedTimeoutMinutes * 60 * 1000;
    let lastActivityAt = Date.now();
    let lastHeartbeatAt = 0;
    let expiryTimer = null;
    let heartbeatInFlight = false;
    let expiring = false;

    const activityUrl = String(config.activityUrl || '');
    const expiredUrl = String(config.expiredUrl || '');
    const csrfToken = String(config.csrfToken || '');
    const heartbeatIntervalMs = Math.max(15000, Math.min(60000, Math.floor(timeoutMs / 2)));
    const expiryCheckIntervalMs = Math.max(5000, Math.min(30000, timeoutMs));

    function redirectToExpiredSession() {
        if (expiring) {
            return;
        }

        expiring = true;
        window.location.assign(expiredUrl || '/session/expired');
    }

    function scheduleExpiryTimer() {
        if (expiryTimer) {
            window.clearTimeout(expiryTimer);
        }

        const remainingMs = Math.max(0, (lastActivityAt + timeoutMs) - Date.now());
        expiryTimer = window.setTimeout(redirectToExpiredSession, remainingMs);
    }

    function updateFromHeartbeat(payload) {
        const nextTimeoutMinutes = Number.parseInt(String(payload?.timeout_minutes || ''), 10);
        if (Number.isFinite(nextTimeoutMinutes) && nextTimeoutMinutes >= 1) {
            timeoutMs = nextTimeoutMinutes * 60 * 1000;
        }

        lastActivityAt = Date.now();
        scheduleExpiryTimer();
    }

    function sendHeartbeat() {
        if (heartbeatInFlight || activityUrl === '' || csrfToken === '') {
            return;
        }

        heartbeatInFlight = true;
        lastHeartbeatAt = Date.now();

        window.fetch(activityUrl, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
            keepalive: true,
            body: '{}',
        }).then(function (response) {
            if (response.status === 401) {
                redirectToExpiredSession();
                return null;
            }

            if (!response.ok) {
                return null;
            }

            return response.json();
        }).then(function (payload) {
            if (!payload || expiring) {
                return;
            }

            updateFromHeartbeat(payload);
        }).catch(function () {
            // Ignore transient network failures; the next activity or timeout check will recover.
        }).finally(function () {
            heartbeatInFlight = false;
        });
    }

    function noteActivity() {
        if (expiring) {
            return;
        }

        const now = Date.now();
        lastActivityAt = now;
        scheduleExpiryTimer();

        if ((now - lastHeartbeatAt) >= heartbeatIntervalMs) {
            sendHeartbeat();
        }
    }

    function checkForExpiry() {
        if (expiring) {
            return;
        }

        if ((Date.now() - lastActivityAt) >= timeoutMs) {
            redirectToExpiredSession();
        }
    }

    [
        'pointerdown',
        'keydown',
        'scroll',
        'touchstart',
        'mousedown',
    ].forEach(function (eventName) {
        window.addEventListener(eventName, noteActivity, { passive: true });
    });

    document.addEventListener('visibilitychange', function () {
        if (document.visibilityState !== 'visible') {
            return;
        }

        checkForExpiry();
        if (!expiring) {
            noteActivity();
        }
    });

    window.addEventListener('focus', function () {
        checkForExpiry();
        if (!expiring) {
            noteActivity();
        }
    });

    window.setInterval(checkForExpiry, expiryCheckIntervalMs);
    scheduleExpiryTimer();
    sendHeartbeat();
})();
