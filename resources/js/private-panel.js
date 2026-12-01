export function createConsentCheck({ initial, read, hide, show, reload, unavailable }) {
    let checking;
    let stale = false;
    let concealed = false;

    function conceal(message) {
        concealed = true;
        hide(message);
    }

    function confirm({ concealFirst = false } = {}) {
        if (stale) return checking;
        if (concealFirst) conceal('Comprobando permisos…');
        checking ??= (async () => {
            try {
                const value = await read();
                if (value !== initial) {
                    stale = true;
                    conceal('Los permisos cambiaron. Actualizando la página…');
                    reload();
                } else if (concealed) {
                    concealed = false;
                    show();
                }
            } catch {
                conceal('No se pudieron comprobar los permisos.');
                unavailable();
            } finally {
                checking = undefined;
            }
        })();
        return checking;
    }

    return { confirm, conceal };
}

function initializeGuard(marker) {
    const content = marker.closest('main');
    const status = document.createElement('div');
    status.hidden = true;
    status.style.margin = '1rem';
    const message = document.createElement('p');
    message.setAttribute('role', 'status');
    const retry = document.createElement('button');
    retry.type = 'button';
    retry.textContent = 'Reintentar comprobación';
    status.append(message, retry);
    content.before(status);
    const display = content.style.display;

    const guard = createConsentCheck({
        initial: marker.dataset.consentState,
        async read() {
            const response = await fetch(marker.dataset.consentUrl, {
                headers: { Accept: 'application/json' },
                cache: 'no-store',
                signal: AbortSignal.timeout(8000),
            });
            if ([401, 403, 419].includes(response.status) || response.redirected) return null;
            if (!response.ok) throw new Error('Consent unavailable');
            const { state } = await response.json();
            if (typeof state !== 'string' || !/^[a-f0-9]{64}$/.test(state)) throw new Error('Consent invalid');
            return state;
        },
        hide(text) {
            content.style.display = 'none';
            status.hidden = false;
            retry.hidden = true;
            message.textContent = text;
        },
        show() {
            if (!document.hidden) {
                content.style.display = display;
                status.hidden = true;
            }
        },
        reload: () => window.location.replace(window.location.href),
        unavailable() { retry.hidden = false; },
    });

    retry.addEventListener('click', () => guard.confirm({ concealFirst: true }));
    window.addEventListener('pagehide', () => guard.conceal('Comprobando permisos…'));
    window.addEventListener('pageshow', event => { if (event.persisted) guard.confirm({ concealFirst: true }); });
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) guard.conceal('Comprobando permisos…');
        else guard.confirm({ concealFirst: true });
    });
    window.addEventListener('focus', () => { if (!document.hidden) guard.confirm(); });
    window.setInterval(() => { if (!document.hidden) guard.confirm(); }, 20000);
}

if (typeof document !== 'undefined') {
    const marker = document.querySelector('[data-consent-state]');
    if (marker) initializeGuard(marker);
}
