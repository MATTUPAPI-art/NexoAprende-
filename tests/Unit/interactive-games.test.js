import assert from 'node:assert/strict';
import { test } from 'node:test';
import { bindSceneTap, scenePoint } from '../../resources/js/interactive-games.js';

test('maps a responsive 8:5 image using its whole normalized canvas', () => {
    const bounds = { left: 20, top: 30, width: 240, height: 150 };
    assert.deepEqual(scenePoint(80, 90, bounds, 1200, 750), { x: .25, y: .4 });
});

test('centers an 8:5 scene inside the 4:3 board and rejects the added bands', () => {
    const bounds = { left: 0, top: 0, width: 360, height: 270 };
    assert.deepEqual(scenePoint(90, 135, bounds, 1200, 750), { x: .25, y: .5 });
    assert.equal(scenePoint(180, 22, bounds, 1200, 750), null);
    assert.equal(scenePoint(180, 248, bounds, 1200, 750), null);
});

test('captures a tap once and cancels drags or interrupted pointers', () => {
    const image = new EventTarget();
    const captured = [];
    const selected = [];
    image.setPointerCapture = id => captured.push(id);
    bindSceneTap(image, (...point) => selected.push(point));
    const send = (type, options = {}) => image.dispatchEvent(Object.assign(new Event(type), {
        pointerId: 1, isPrimary: true, button: 0, clientX: 50, clientY: 100, ...options,
    }));

    send('pointerdown');
    send('pointerup', { pointerId: 2 });
    send('pointerup', { clientX: 54 });
    send('pointerup');
    send('pointerdown');
    send('pointermove', { clientY: 132 });
    send('pointerup');
    send('pointerdown');
    send('pointercancel');
    send('pointerup');
    send('pointerdown');
    send('lostpointercapture');
    send('pointerup');

    assert.deepEqual(captured, [1, 1, 1, 1]);
    assert.deepEqual(selected, [[54, 100]]);
});

test('ignores outer letterboxing and pillarboxing without cropping embedded image bands', () => {
    const tall = { left: 10, top: 10, width: 240, height: 250 };
    assert.equal(scenePoint(130, 50, tall, 1200, 750), null);
    assert.deepEqual(scenePoint(130, 135, tall, 1200, 750), { x: .5, y: .5 });
    const wide = { left: 0, top: 0, width: 300, height: 100 };
    assert.equal(scenePoint(50, 50, wide, 1200, 750), null);
    assert.deepEqual(scenePoint(150, 50, wide, 1200, 750), { x: .5, y: .5 });
});
