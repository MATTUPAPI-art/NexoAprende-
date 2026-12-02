import '../css/auth-controls.css';
import './turnstile-form.js';

for (const input of document.querySelectorAll('input[type="password"][id]')) {
    input.classList.add('password-with-toggle');
    const control = document.createElement('button');
    control.type = 'button';
    control.className = 'password-visibility';
    control.setAttribute('aria-controls', input.id);
    control.setAttribute('aria-pressed', 'false');
    const field = input.labels?.[0]?.textContent.trim().toLowerCase() || 'contraseña';
    control.setAttribute('aria-label', `Mostrar ${field}`);
    control.innerHTML = '<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-6 10-6 10 6 10 6-3.6 6-10 6-10-6-10-6Z"/><circle cx="12" cy="12" r="2.5"/><path class="eye-slash" d="m4 4 16 16"/></svg>';
    control.addEventListener('click', () => {
        const visible = input.type === 'password';
        input.type = visible ? 'text' : 'password';
        control.setAttribute('aria-label', `${visible ? 'Ocultar' : 'Mostrar'} ${field}`);
        control.setAttribute('aria-pressed', String(visible));
    });
    const wrapper = document.createElement('div');
    wrapper.className = 'password-control';
    input.before(wrapper);
    wrapper.append(input, control);
}

for (const form of document.querySelectorAll('.lumina-auth form')) {
    let submitted = false;
    let button;
    let label;
    form.addEventListener('submit', (event) => {
        if (event.defaultPrevented) return;
        if (submitted) {
            event.preventDefault();
            return;
        }
        button = event.submitter ?? form.querySelector('button[type="submit"]');
        if (!button) return;
        submitted = true;
        label = button.textContent;
        button.textContent = 'Procesando…';
        button.setAttribute('aria-disabled', 'true');
        form.setAttribute('aria-busy', 'true');
    });
    window.addEventListener('pageshow', () => {
        if (!submitted) return;
        submitted = false;
        button.textContent = label;
        button.removeAttribute('aria-disabled');
        form.removeAttribute('aria-busy');
    });
}
