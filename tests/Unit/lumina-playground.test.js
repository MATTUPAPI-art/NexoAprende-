import assert from 'node:assert/strict';
import test from 'node:test';
import { scoreBounce } from '../../resources/js/lumina-playground.js';

test('un lanzamiento puntuable da un punto inicial y un máximo de tres', () => {
    const flight = { bounces: 0 };
    const scores = Array.from({ length: 10 }, () => scoreBounce(flight));
    assert.deepEqual(scores, [1, 0, 0, 0, 0, 2, 0, 0, 0, 0]);
    assert.equal(scoreBounce(null), 0);
    assert.equal(scoreBounce({ bounces: 0 }), 1);
});
