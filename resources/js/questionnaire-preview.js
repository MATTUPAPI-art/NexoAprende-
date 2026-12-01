export function validatePreviewQuestion(question) {
    const inputs = [...question.querySelectorAll('input, textarea, select')];
    const required = question.dataset.required === 'true';
    if (question.dataset.type === 'multiple_choice' && required && inputs.length) {
        inputs[0].setCustomValidity(inputs.some(input => input.checked) ? '' : 'Selecciona al menos una opción.');
    }
    const invalid = inputs.find(input => !input.checkValidity());
    if (invalid) {
        invalid.reportValidity();
        return false;
    }
    if (required && !inputs.length) {
        question.tabIndex = -1;
        question.focus();
        return false;
    }
    return true;
}

if (typeof document !== 'undefined') document.addEventListener('DOMContentLoaded', () => {
    const preview = document.querySelector('#questionnaire-preview');
    const check = preview?.querySelector('#preview-check');
    if (!check) return;
    const reset = preview.querySelector('#preview-reset');
    const status = preview.querySelector('#preview-status');
    const questions = [...preview.querySelectorAll('.preview-question')];
    check.disabled = false;
    reset.disabled = false;
    check.addEventListener('click', () => {
        status.textContent = questions.every(validatePreviewQuestion)
            ? 'Las respuestas de prueba son válidas.' : 'Completa las preguntas obligatorias y revisa los valores.';
    });
    reset.addEventListener('click', () => {
        for (const input of preview.querySelectorAll('input, textarea, select')) {
            if (['radio', 'checkbox'].includes(input.type)) input.checked = false;
            else input.value = '';
            input.setCustomValidity('');
        }
        status.textContent = 'Respuestas de prueba reiniciadas.';
        preview.dispatchEvent(new Event('questionnaire:reset'));
    });
    preview.addEventListener('input', event => {
        const group = event.target.closest('[data-type="multiple_choice"]');
        group?.querySelector('input')?.setCustomValidity('');
        status.textContent = '';
    });
});
