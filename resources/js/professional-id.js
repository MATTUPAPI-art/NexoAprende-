export async function copyProfessionalId(value, clipboard, select) {
    try {
        await clipboard.writeText(value);
        return 'Identificador copiado.';
    } catch {
        select();
        return 'No se pudo copiar automáticamente. El identificador está seleccionado para copiarlo.';
    }
}

if (typeof document !== 'undefined') {
    for (const container of document.querySelectorAll('[data-public-id-copy]')) {
        const input = container.querySelector('input');
        const button = container.querySelector('button');
        const status = container.querySelector('[role="status"]');
        button.hidden = false;
        button.addEventListener('click', async () => {
            status.textContent = '';
            status.textContent = await copyProfessionalId(input.value, navigator.clipboard, () => {
                input.focus();
                input.select();
            });
        });
    }
}
