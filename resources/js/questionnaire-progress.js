export function countAnsweredQuestions(groups) {
    return groups.filter(group => [...group.querySelectorAll('input, textarea, select')].some(input => {
        if (input.type === 'radio' || input.type === 'checkbox') return input.checked;
        return input.value.trim() !== '';
    })).length;
}

if (typeof document !== 'undefined') {
    for (const root of document.querySelectorAll('[data-questionnaire-reading]')) {
        const indicator = root.querySelector('[data-answer-progress]');
        if (!indicator) continue;
        const groups = [...root.querySelectorAll('[data-answer-group]')];
        const bar = indicator.querySelector('progress');
        const label = indicator.querySelector('[role="status"]');
        function update() {
            const total = countAnsweredQuestions(groups);
            bar.value = total;
            const text = `${total} de ${groups.length} preguntas respondidas`;
            if (label.textContent !== text) label.textContent = text;
        }
        root.addEventListener('input', update);
        root.addEventListener('change', update);
        root.addEventListener('questionnaire:reset', update);
        window.addEventListener('pageshow', update);
        update();
        indicator.hidden = false;
    }
}
