const errors = {
    401: 'Inicia sesión nuevamente antes de enviar tu pregunta.',
    403: 'Esta conversación no está disponible en el perfil actual.',
    419: 'Tu sesión caducó. Recarga la página antes de volver a enviar.',
    422: 'Escribe una pregunta de 3 a 400 caracteres o elige una ayuda disponible.',
    429: 'Has llegado al límite de mensajes. Espera un minuto antes de volver a preguntar.',
};
const unavailable = 'No se pudo confirmar la respuesta. Puedes reintentar.';

window.addEventListener('pageshow', (event) => {
    if (event.persisted) location.reload();
});

for (const form of document.querySelectorAll('[data-foxy-transport]')) {
    const button = form.querySelector('button[type="submit"]');
    const field = form.elements.namedItem('question');
    let pending = false;

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (pending) return;

        const body = new FormData(form, event.submitter);
        if (body.has('topic')) body.delete('question');
        const question = body.get('question')?.trim();
        const emit = (type, detail) => form.dispatchEvent(new CustomEvent('foxy:' + type, { detail }));
        pending = true;
        button.disabled = true;
        form.setAttribute('aria-busy', 'true');
        emit('pending', { question, topic: body.get('topic') });
        let answer;
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body,
                headers: { Accept: 'application/json' },
                redirect: 'error',
                signal: AbortSignal.timeout(40000),
            });
            if (response.ok) {
                const payload = await response.json();
                answer = typeof payload?.status === 'string' && typeof payload?.text === 'string'
                    ? payload : { status: 'error', text: unavailable };
            } else {
                answer = { status: 'error', text: errors[response.status] ?? unavailable };
            }
        } catch (error) {
            answer = { status: 'error', text: error.name === 'TimeoutError'
                ? 'Foxy tardó demasiado en responder. Puedes reintentar.'
                : 'La conexión se interrumpió. Puedes volver a enviar tu pregunta.' };
        } finally {
            pending = false;
            button.disabled = false;
            form.removeAttribute('aria-busy');
        }
        if (field && field.value === body.get('question') && ['guide', 'generated'].includes(answer.status)) {
            field.value = '';
            field.dispatchEvent(new Event('input'));
        }
        emit('settled', answer);
    });
}
