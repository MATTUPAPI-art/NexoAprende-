import test from 'node:test';
import assert from 'node:assert/strict';
import { createConsentCheck } from '../../resources/js/private-panel.js';
import { copyProfessionalId } from '../../resources/js/professional-id.js';

test('restoring a tab conceals the old view before checking consent and reloads on change', async () => {
    let respond;
    const events = [];
    const check = createConsentCheck({
        initial: 'before',
        read: () => new Promise(resolve => { respond = resolve; }),
        hide: () => events.push('hide'),
        show: () => events.push('show'),
        reload: () => events.push('reload'),
        unavailable: () => assert.fail('expected server response'),
    });
    const pending = check.confirm({ concealFirst: true });
    assert.deepEqual(events, ['hide']);
    assert.equal(check.confirm(), pending);
    respond('after');
    await pending;
    await check.confirm();
    assert.deepEqual(events, ['hide', 'hide', 'reload']);
});

test('an unavailable consent check keeps the data concealed until an explicit successful retry', async () => {
    const events = [];
    let online = false;
    const check = createConsentCheck({
        initial: 'current',
        async read() {
            if (!online) throw new Error('offline');
            return 'current';
        },
        hide: () => events.push('hide'),
        show: () => events.push('show'),
        reload: () => assert.fail('consent has not changed'),
        unavailable: () => events.push('retry'),
    });
    await check.confirm();
    assert.deepEqual(events, ['hide', 'retry']);
    online = true;
    await check.confirm();
    assert.deepEqual(events, ['hide', 'retry', 'show']);
});

test('copies the exact public ID and falls back to selection after clipboard failure', async () => {
    const values = [];
    const select = () => values.push('selected');
    const value = 'a1'.repeat(12);
    assert.equal(await copyProfessionalId(value, { async writeText(text) { values.push(text); } }, select), 'Identificador copiado.');
    assert.match(await copyProfessionalId(value, undefined, select), /seleccionado/);
    assert.deepEqual(values, [value, 'selected']);
});
