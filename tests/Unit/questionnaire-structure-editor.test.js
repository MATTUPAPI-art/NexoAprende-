import assert from 'node:assert/strict';
import test from 'node:test';
import {
    confirmStructure, createStructureCoordinator, moveQuestion,
} from '../../resources/js/questionnaire-structure-editor.js';

const revision = 'a'.repeat(64);

test('movement by button or drag returns a new canonical order without dropping items', () => {
    const ids = ['21', '22', '23'];
    assert.deepEqual(moveQuestion(ids, '21', '22', true), ['22', '21', '23']);
    assert.deepEqual(moveQuestion(ids, '23', '21'), ['23', '21', '22']);
    assert.equal(moveQuestion(ids, '21', '21'), ids);
    assert.equal(moveQuestion(ids, '21', '999'), ids);
    assert.deepEqual(ids, ['21', '22', '23']);
});

test('only an exact confirmed order can replace the visible order and counter', () => {
    assert.equal(confirmStructure({ revision, ids: [22, 21] }, ['22', '21']), revision);
    for (const ids of [[21, 22], [22, 22], [22], [22, 21, 23], ['22', '21']]) {
        assert.throws(() => confirmStructure({ revision, ids }, ['22', '21']), { uncertain: true });
    }
});

test('waits for autosave and takes one structural request despite repeated clicks', async () => {
    const events = [];
    let release;
    const saving = new Promise(resolve => { release = resolve; });
    const coordinator = createStructureCoordinator({
        blocked: () => false,
        changed: () => events.push(coordinator.busy ? 'busy' : 'idle'),
        failed: () => assert.fail('unexpected error'),
    });
    const operation = {
        prepare: () => saving,
        send: async () => { events.push('write'); return { structure: { revision, ids: [1, 2] } }; },
        confirm: result => { confirmStructure(result.structure, ['1', '2']); events.push('confirmed'); },
    };
    const first = coordinator.run(operation);
    assert.equal(await coordinator.run(operation), false);
    assert.deepEqual(events, ['busy']);
    release(true);
    assert.equal(await first, true);
    assert.deepEqual(events, ['busy', 'write', 'confirmed', 'idle']);
});

test('an active upload or an invalid source draft prevents a structural write', async () => {
    let uploading = true;
    const coordinator = createStructureCoordinator({
        blocked: () => uploading,
        changed: () => {},
        failed: () => assert.fail('unexpected error'),
    });
    const operation = {
        prepare: async () => false,
        send: () => assert.fail('writing while blocked'),
        confirm: () => assert.fail('applying an unconfirmed change'),
    };
    assert.equal(await coordinator.run(operation), false);
    uploading = false;
    assert.equal(await coordinator.run(operation), false);
    assert.equal(coordinator.busy, false);
});

test('a lost deletion response or stale order preserves the visible draft and requires a reload', async () => {
    for (const error of [{ uncertain: true }, { status: 409 }]) {
        let writes = 0;
        let review;
        const draft = ['1', '2'];
        const coordinator = createStructureCoordinator({
            blocked: () => false,
            changed: () => {},
            failed: (_, requiresReview) => { review = requiresReview; },
        });
        const operation = {
            send: async () => { writes++; throw error; },
            confirm: () => draft.pop(),
        };
        assert.equal(await coordinator.run(operation), false);
        assert.equal(await coordinator.run(operation), false);
        assert.equal(writes, 1);
        assert.equal(review, true);
        assert.deepEqual(draft, ['1', '2']);
    }
});
