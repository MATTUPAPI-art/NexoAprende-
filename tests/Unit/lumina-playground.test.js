import assert from 'node:assert/strict';
import test from 'node:test';
import { bounceAward, scoreBounce } from '../../resources/js/lumina-playground.js';

test('un lanzamiento puntuable da un punto inicial y un máximo de tres', () => {
    const flight = { bounces: 0 };
    const scores = Array.from({ length: 10 }, () => scoreBounce(flight));
    assert.deepEqual(scores, [1, 0, 0, 0, 0, 2, 0, 0, 0, 0]);
    assert.equal(scoreBounce(null), 0);
    assert.equal(scoreBounce({ bounces: 0 }), 1);
});

test('el sexto rebote señala el total de tres y suma solo los dos restantes', () => {
    const flight = { id: 17, bounces: 0 };
    const awards = Array.from({ length: 9 }, () => bounceAward(flight)).filter(Boolean);
    assert.deepEqual(awards, [{ kind: 'launch', id: 17, value: 1, delta: 1 }, { kind: 'launch', id: 17, value: 3, delta: 2 }]);
});
