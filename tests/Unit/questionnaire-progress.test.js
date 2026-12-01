import test from 'node:test';
import assert from 'node:assert/strict';
import { countAnsweredQuestions } from '../../resources/js/questionnaire-progress.js';

test('counts answered groups once, including a selection of zero', () => {
    const group = (...controls) => ({ querySelectorAll: () => controls });
    assert.equal(countAnsweredQuestions([
        group({ type: 'text', value: '   ' }),
        group({ type: 'radio', value: '0', checked: true }),
        group({ type: 'checkbox', checked: true }, { type: 'checkbox', checked: true }),
        group({ type: 'textarea', value: 'Texto de prueba' }),
        group({ type: 'select-one', value: '' }),
    ]), 3);
});
