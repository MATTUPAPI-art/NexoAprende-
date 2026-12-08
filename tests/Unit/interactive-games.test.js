import assert from 'node:assert/strict';
import { test } from 'node:test';
import { scenePoint } from '../../resources/js/interactive-games.js';

test('maps a responsive 8:5 image using its whole normalized canvas', () => {
    const bounds = { left: 20, top: 30, width: 240, height: 150 };
    assert.deepEqual(scenePoint(80, 90, bounds, 1200, 750), { x: .25, y: .4 });
});

test('ignores outer letterboxing and pillarboxing without cropping embedded image bands', () => {
    const tall = { left: 10, top: 10, width: 240, height: 250 };
    assert.equal(scenePoint(130, 50, tall, 1200, 750), null);
    assert.deepEqual(scenePoint(130, 135, tall, 1200, 750), { x: .5, y: .5 });
    const wide = { left: 0, top: 0, width: 300, height: 100 };
    assert.equal(scenePoint(50, 50, wide, 1200, 750), null);
    assert.deepEqual(scenePoint(150, 50, wide, 1200, 750), { x: .5, y: .5 });
});
