import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import { runInNewContext } from 'node:vm';

const script = readFileSync(new URL('../../resources/js/turnstile-form.js', import.meta.url), 'utf8');

function target(properties = {}) {
    return Object.assign({
        listeners: {},
        addEventListener(name, listener) { this.listeners[name] = listener; },
        fire(name, event) { this.listeners[name](event); },
    }, properties);
}

function fixture(action = 'signup_google') {
    const widget = { clientWidth: 290, dataset: { action, sitekey: 'fixture' } };
    const status = {};
    const retry = target();
    const response = { value: '' };
    const form = target({ elements: { namedItem: () => response } });
    const check = {
        dataset: {},
        closest: () => form,
        querySelector: (selector) => ({ '[data-security-widget]': widget, '[data-security-status]': status, '[data-security-retry]': retry })[selector],
    };
    const scripts = [];
    const window = target();
    const document = {
        querySelector: () => check,
        createElement: () => target({ remove() {} }),
        head: { append: (element) => scripts.push(element) },
    };
    const timers = new Map();
    let timerId = 0;
    const context = {
        document, window,
        setTimeout(callback) { timers.set(++timerId, callback); return timerId; },
        clearTimeout(id) { timers.delete(id); },
    };
    runInNewContext(script, context);

    function submit() {
        let prevented = false;
        form.fire('submit', { preventDefault: () => { prevented = true; } });
        return !prevented;
    }
    const onload = (index = 0) => window[new URL(scripts[index].src).searchParams.get('onload')];
    return {
        window, scripts, status, retry, response, submit, onload,
        expireLoad: () => timers.values().next().value(),
        reinitialize: () => runInNewContext(script, { ...context }),
    };
}

for (const action of ['signup_google', 'signup_tutor', 'signup_professional']) {
    test(`espera el callback tardío de Cloudflare y renderiza una vez para ${action}`, () => {
        const ui = fixture(action);
        let readyCalls = 0;
        let renders = 0;
        ui.window.turnstile = {
            ready() { readyCalls += 1; throw new Error('API todavía no disponible'); },
            render(element, config) {
                assert.equal(config.action, action);
                renders += 1;
                return 'fixture-widget';
            },
            reset() {},
        };
        ui.scripts[0].listeners.load?.();
        ui.window.fire('pageshow', { persisted: true });
        assert.equal(readyCalls, 0);
        assert.equal(renders, 0);
        assert.equal(ui.scripts.length, 1);
        assert.equal(ui.submit(), false);
        const onload = ui.onload();
        assert.equal(typeof onload, 'function');
        onload();
        onload();
        ui.reinitialize();
        assert.equal(renders, 1);
        assert.equal(ui.scripts.length, 1);
    });
}

test('el formulario exige el campo de respuesta y renueva tras caducidad o restauración', () => {
    const ui = fixture();
    let options;
    let resets = 0;
    ui.window.turnstile = {
        render: (element, config) => { options = config; return 'fixture-widget'; },
        reset: (id) => { assert.equal(id, 'fixture-widget'); resets += 1; },
    };
    ui.onload()();
    assert.equal(options.action, 'signup_google');
    assert.equal(options.size, 'compact');
    assert.equal(ui.submit(), false);
    options.callback('valid-fixture');
    assert.equal(ui.retry.hidden, false);
    assert.equal(ui.submit(), false);
    ui.response.value = 'valid-fixture';
    assert.equal(ui.submit(), true);
    options['expired-callback']();
    assert.equal(ui.response.value, '');
    assert.equal(ui.submit(), false);
    ui.retry.fire('click');
    ui.window.fire('pageshow', { persisted: true });
    assert.equal(resets, 2);
    assert.equal(ui.submit(), false);
    ui.response.value = 'renewed-fixture';
    options.callback('renewed-fixture');
    assert.equal(ui.submit(), true);
    ui.retry.fire('click');
    assert.equal(ui.response.value, '');
    assert.equal(ui.submit(), false);
});

test('si el script falla, se muestra un mensaje y se permite volver a cargarlo', () => {
    const ui = fixture();
    ui.scripts[0].fire('error');
    assert.equal(ui.retry.hidden, false);
    assert.match(ui.status.textContent, /No se pudo cargar/);
    ui.retry.fire('click');
    assert.equal(ui.scripts.length, 2);
    assert.equal(ui.submit(), false);
});

test('un callback de una carga vencida no modifica el nuevo intento', () => {
    const ui = fixture();
    const staleOnload = ui.onload();
    ui.expireLoad();
    assert.match(ui.status.textContent, /tardó demasiado/);
    ui.retry.fire('click');
    let renders = 0;
    ui.window.turnstile = {
        render() { renders += 1; return 'fixture-widget'; },
        reset() {},
    };
    staleOnload();
    assert.equal(renders, 0);
    ui.onload(1)();
    assert.equal(renders, 1);
});

test('distingue un dominio no autorizado de un fallo recuperable del desafío', () => {
    const ui = fixture();
    let options;
    ui.window.turnstile = {
        render(element, config) { options = config; return 'fixture-widget'; },
        reset() {},
    };
    ui.onload()();
    assert.equal(options['error-callback']('110200'), true);
    assert.equal(ui.submit(), false);
    assert.match(ui.status.textContent, /no autoriza este dominio/);
    assert.equal(ui.retry.hidden, true);
    assert.equal(options['error-callback']('200500'), true);
    assert.match(ui.status.textContent, /200500/);
    assert.equal(ui.retry.hidden, false);
});
