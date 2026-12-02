const check = document.querySelector('[data-security-check]');

if (check && !check.dataset.securityInitialized) {
    check.dataset.securityInitialized = 'true';
    const target = check.querySelector('[data-security-widget]');
    const status = check.querySelector('[data-security-status]');
    const retry = check.querySelector('[data-security-retry]');
    const form = check.closest('form');
    let widgetId;
    let verifiedToken;
    let api;
    let loading = false;
    let loadAttempt = 0;
    let lastFailure;

    function update(message, canRetry = false) {
        status.textContent = message;
        retry.hidden = !canRetry;
    }

    function invalidate(message, canRetry = true) {
        clearResponse();
        lastFailure = message;
        update(message, canRetry);
    }

    function clearResponse() {
        verifiedToken = undefined;
        const response = form.elements.namedItem('cf-turnstile-response');
        if (response) response.value = '';
    }

    function handleWidgetError(errorCode) {
        const code = String(errorCode);
        if (code === '110200') {
            invalidate('Turnstile no autoriza este dominio (110200). Contacta con soporte.', false);
        } else if (['110100', '110110', '400020', '400021', '400070'].includes(code)) {
            invalidate(`El widget de seguridad requiere revisión (${code}). Contacta con soporte.`, false);
        } else if (code === '200100') {
            invalidate('Revisa la fecha y hora del dispositivo y recarga la página (200100).', false);
        } else if (code === '200500') {
            invalidate('No se pudo cargar el desafío de seguridad (200500). Comprueba tu conexión y vuelve a intentarlo.');
        } else {
            const detail = /^\d{6}$/.test(code) ? ` (${code})` : '';
            invalidate(`No se pudo verificar${detail}. Puedes renovar el desafío.`);
        }
        return true;
    }

    function render() {
        widgetId = api.render(target, {
            sitekey: target.dataset.sitekey,
            action: target.dataset.action,
            language: 'es',
            size: target.clientWidth < 300 ? 'compact' : 'flexible',
            theme: 'light',
            'refresh-expired': 'auto',
            'refresh-timeout': 'auto',
            callback: (token) => {
                verifiedToken = token;
                lastFailure = undefined;
                update('Verificación completada.', true);
            },
            'expired-callback': () => invalidate('La verificación caducó. Completa el nuevo desafío.'),
            'timeout-callback': () => invalidate('Se agotó el tiempo. Completa el nuevo desafío.'),
            'error-callback': handleWidgetError,
        });
    }

    function restart() {
        if (loading) return;
        clearResponse();
        lastFailure = undefined;
        update('Preparando verificación de seguridad…');
        if (api) {
            try {
                if (widgetId === undefined) render();
                else api.reset(widgetId);
            } catch {
                invalidate('No se pudo iniciar o renovar la verificación. Inténtalo de nuevo.');
            }
            return;
        }

        loading = true;
        const script = document.createElement('script');
        const onload = `luminaTurnstileLoaded${++loadAttempt}`;
        script.src = `https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&onload=${onload}`;
        script.async = true;
        let settled = false;

        function settle() {
            if (settled) return false;
            settled = true;
            loading = false;
            clearTimeout(timeout);
            delete window[onload];
            return true;
        }

        function fail(message) {
            if (!settle()) return;
            script.remove();
            invalidate(message);
        }

        const timeout = setTimeout(() => {
            fail('La verificación tardó demasiado en cargar. Inténtalo de nuevo.');
        }, 15000);
        // The script's DOM load event can precede Cloudflare's API readiness.
        window[onload] = () => {
            const loadedApi = window.turnstile;
            if (typeof loadedApi?.render !== 'function' || typeof loadedApi?.reset !== 'function') {
                fail('El servicio de verificación no se inició correctamente. Inténtalo de nuevo.');
                return;
            }
            if (!settle()) return;
            api = loadedApi;
            restart();
        };
        script.addEventListener('error', () => {
            fail('No se pudo cargar la verificación. Comprueba tu conexión e inténtalo de nuevo.');
        }, { once: true });
        document.head.append(script);
    }

    form.addEventListener('submit', (event) => {
        if (verifiedToken && form.elements.namedItem('cf-turnstile-response')?.value === verifiedToken) return;
        event.preventDefault();
        if (!lastFailure && !loading) {
            update('Completa la verificación antes de enviar el formulario.', true);
        }
    });
    retry.addEventListener('click', restart);
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) restart();
    });
    restart();
}
