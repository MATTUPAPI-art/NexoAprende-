import assert from 'node:assert/strict';
import test from 'node:test';
import { createPublicationAction } from '../../resources/js/questionnaire-publication.js';
import { validatePreviewQuestion } from '../../resources/js/questionnaire-preview.js';

test('waits for a confirmed draft and prevents duplicate requests until confirmation', async () => {
    let blocked = true;
    let resolve;
    let requests = 0;
    let confirmed = 0;
    const states = [];
    const action = createPublicationAction({
        blocked: () => blocked,
        changed: () => states.push(action.busy),
        failed: assert.fail,
    });
    const send = () => {
        requests++;
        return new Promise(done => { resolve = done; });
    };
    const confirm = result => { confirmed = result.number; };
    assert.equal(await action.run(send, confirm), false);
    blocked = false;
    const pending = action.run(send, confirm);
    assert.equal(await action.run(send, confirm), false);
    assert.equal(requests, 1);
    assert.equal(confirmed, 0);
    resolve({ number: 2 });
    assert.equal(await pending, true);
    assert.equal(confirmed, 2);
    assert.deepEqual(states, [true, false]);
});

test('allows validation retry but prevents further writes after a conflict or uncertain response', async () => {
    for (const error of [{ status: 409 }, { uncertain: true }]) {
        const failures = [];
        const action = createPublicationAction({
            blocked: () => false,
            changed() {},
            failed: (_error, review) => failures.push(review),
        });
        const reject = reason => async () => { throw reason; };
        assert.equal(await action.run(reject({ status: 422 }), assert.fail), false);
        assert.equal(await action.run(async () => ({}), () => {}), true);
        assert.equal(await action.run(reject(error), assert.fail), false);
        assert.equal(await action.run(assert.fail, assert.fail), false);
        assert.deepEqual(failures, [false, true]);
    }
});

test('requires at least one checkbox, focuses an empty required group and respects native validity', () => {
    let error = '';
    let reported = false;
    let focused = false;
    const first = {
        checked: false,
        setCustomValidity(message) { error = message; },
        checkValidity: () => !error,
        reportValidity: () => { reported = true; },
    };
    const second = { checked: false, checkValidity: () => true };
    const group = {
        dataset: { required: 'true', type: 'multiple_choice' },
        querySelectorAll: () => [first, second],
    };
    assert.equal(validatePreviewQuestion(group), false);
    assert.equal(reported, true);
    second.checked = true;
    assert.equal(validatePreviewQuestion(group), true);
    assert.equal(error, '');

    const empty = { ...group, querySelectorAll: () => [], focus: () => { focused = true; } };
    assert.equal(validatePreviewQuestion(empty), false);
    assert.equal(focused, true);
    assert.equal(empty.tabIndex, -1);

    first.checkValidity = () => false;
    assert.equal(validatePreviewQuestion({ ...group, dataset: { type: 'date', required: 'false' } }), false);
});
