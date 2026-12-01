import assert from 'node:assert/strict';
import test from 'node:test';
import { createMetadataAutosave } from '../../resources/js/questionnaire-metadata-editor.js';

function setup(send, isOnline) {
    const draft = { title: 'Primera versión', is_active: true };
    const requests = [];
    const editor = createMetadataAutosave({
        initialRevision: 'base',
        read: () => draft,
        save: payload => {
            requests.push(payload);
            return send(payload, requests.length);
        },
        confirmed: () => {},
        changed: () => {},
        delay: 60000,
        isOnline,
    });
    return { draft, requests, editor };
}

test('serializes edits made during an in-flight save and uses the confirmed revision', async () => {
    let confirm;
    const firstResponse = new Promise(resolve => { confirm = resolve; });
    const { draft, requests, editor } = setup((_, count) =>
        count === 1 ? firstResponse : Promise.resolve({ revision: 'next', metadata: {} }));
    editor.edit();
    const first = editor.flush();
    draft.title = 'Versión posterior';
    editor.edit();
    await editor.flush();
    assert.equal(requests.length, 1);
    confirm({ revision: 'confirmed', metadata: {} });
    await first;
    assert.deepEqual(requests.map(({ revision, title }) => [revision, title]), [
        ['base', 'Primera versión'], ['confirmed', 'Versión posterior'],
    ]);
    assert.equal(editor.state.dirty, false);
});

test('resends only the ambiguous snapshot for explicit reconciliation before saving newer edits', async () => {
    const { draft, requests, editor } = setup(async (_, count) => {
        if (count === 1) throw Object.assign(new Error('Sin confirmación'), { uncertain: true });
        return { revision: 'revision-' + count, metadata: {}, reconciled: count === 2 ? true : null };
    });
    editor.edit();
    await editor.flush();
    draft.title = 'Borrador más reciente';
    editor.edit();
    assert.equal(requests.length, 1);
    await editor.flush();
    assert.deepEqual(requests[1], { ...requests[0], reconcile: true });
    assert.deepEqual(requests[2], { title: 'Borrador más reciente', is_active: true, revision: 'revision-2' });
    assert.equal(editor.state.dirty, false);
});

test('keeps the draft on conflict and blocks further writes', async () => {
    const { draft, requests, editor } = setup(async () => {
        throw Object.assign(new Error('Conflicto de edición'), { status: 409 });
    });
    editor.edit();
    await editor.flush();
    editor.edit();
    await editor.flush();
    assert.equal(requests.length, 1);
    assert.equal(editor.state.conflict, true);
    assert.equal(editor.state.dirty, true);
    assert.equal(draft.title, 'Primera versión');
});

test('validates empty titles and permits a manual retry after session recovery', async () => {
    const { draft, requests, editor } = setup(async (_, count) => {
        if (count === 1) throw new Error('Sesión expirada');
        return { revision: 'confirmed', metadata: {} };
    });
    draft.title = '';
    editor.edit();
    await editor.flush();
    assert.equal(requests.length, 0);
    assert.deepEqual(editor.state.error.fields, ['title']);

    draft.title = 'Corregido';
    editor.edit();
    await editor.flush();
    assert.equal(editor.state.dirty, true);
    await editor.flush();
    assert.deepEqual(requests[1], requests[0]);
    assert.equal(editor.state.dirty, false);
});

test('recovers the corrected draft when the previous unconfirmed payload was invalid', async () => {
    const { draft, requests, editor } = setup(async (payload, count) => {
        if (count === 1) throw Object.assign(new Error('Sin conexión'), { uncertain: true });
        if (payload.reconcile) return { revision: 'base', reconciled: false, metadata: {} };
        if (payload.title.length > 120) {
            throw Object.assign(new Error('Título demasiado largo'), { status: 422, fields: ['title'] });
        }
        return { revision: 'confirmed', metadata: {} };
    });
    draft.title = 'a'.repeat(121);
    editor.edit();
    await editor.flush();
    draft.title = 'Título corregido';
    editor.edit();
    await editor.flush();
    assert.equal(requests.at(-1).title, 'Título corregido');
    assert.equal(editor.state.dirty, false);
});

test('offline edits stay pending without sending a request and retry sends the latest draft', async () => {
    let online = false;
    const { draft, requests, editor } = setup(
        async () => ({ revision: 'confirmed', reconciled: null, metadata: {} }), () => online,
    );
    editor.edit();
    await editor.flush();
    assert.equal(editor.state.error.offline, true);
    draft.title = 'Último título';
    draft.description = 'Última descripción';
    draft.instructions = 'Últimas instrucciones';
    draft.visibility = 'assigned';
    draft.is_active = false;
    editor.edit();
    await editor.flush();
    assert.equal(requests.length, 0);
    assert.equal(editor.state.dirty, true);

    online = true;
    await editor.flush();
    assert.deepEqual(requests, [{ ...draft, revision: 'base' }]);
    assert.equal(editor.state.dirty, false);
});

test('connection loss during a write waits for a single explicit reconciliation and saves the later draft', async () => {
    let loseResponse;
    let confirmBase;
    const first = new Promise((_, reject) => { loseResponse = reject; });
    const check = new Promise(resolve => { confirmBase = resolve; });
    const { draft, requests, editor } = setup((_, count) => {
        if (count === 1) return first;
        if (count === 2) return check;
        return Promise.resolve({ revision: 'latest', reconciled: null, metadata: {} });
    });
    editor.edit();
    const active = editor.flush();
    draft.title = 'Escrito durante la solicitud';
    editor.edit();
    loseResponse(Object.assign(new Error('Sin confirmación'), { uncertain: true }));
    await active;
    const retry = editor.flush();
    await editor.flush();
    await editor.flush();
    assert.equal(requests.length, 2);
    assert.equal(editor.state.dirty, true);
    confirmBase({ revision: 'base', reconciled: false, metadata: {} });
    await retry;
    assert.deepEqual(requests[2], { ...draft, revision: 'base' });
    assert.equal(editor.state.dirty, false);
});

test('a recoverable error during reconciliation retains the snapshot and the latest draft', async () => {
    const { draft, requests, editor } = setup(async (_, count) => {
        if (count === 1) throw Object.assign(new Error('Sin confirmación'), { uncertain: true });
        if (count === 2) throw Object.assign(new Error('Reintenta más tarde'), { status: 429 });
        if (count === 3) return { revision: 'base', reconciled: false, metadata: {} };
        return { revision: 'latest', reconciled: null, metadata: {} };
    });
    editor.edit();
    await editor.flush();
    draft.title = 'Borrador pendiente';
    editor.edit();
    await editor.flush();
    assert.equal(editor.state.dirty, true);
    assert.equal(editor.state.error.status, 429);
    await editor.flush();
    assert.deepEqual(requests[2], requests[1]);
    assert.deepEqual(requests[3], { ...draft, revision: 'base' });
    assert.equal(editor.state.dirty, false);
});

for (const locked of [false, true]) {
    test(locked ? 'assignment during recovery freezes the draft' : 'another tab during disconnection keeps its changes', async () => {
        const { draft, requests, editor } = setup(async (_, count) => {
            if (count === 1) throw Object.assign(new Error('Sin confirmación'), { uncertain: true });
            throw Object.assign(new Error('Cambió en otra pestaña'), locked
                ? { status: 422, fields: ['questionnaire'] } : { status: 409 });
        });
        editor.edit();
        await editor.flush();
        draft.title = 'Conservar borrador';
        editor.edit();
        await editor.flush();
        await editor.flush();
        assert.equal(requests.length, 2);
        assert.equal(editor.state.locked, locked);
        assert.equal(editor.state.conflict, !locked);
        assert.equal(editor.state.dirty, true);
        assert.equal(draft.title, 'Conservar borrador');
    });
}
