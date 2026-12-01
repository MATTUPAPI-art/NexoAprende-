export function createMetadataAutosave({
    initialRevision, read, save, changed, confirmed, delay = 800,
    isOnline = () => globalThis.navigator?.onLine !== false,
}) {
    let revision = initialRevision;
    let version = 0;
    let pending = null;
    let timer = null;
    const state = { dirty: false, saving: false, locked: false, conflict: false, error: null };

    function cancelTimer() {
        clearTimeout(timer);
        timer = null;
    }

    function lock() {
        state.locked = true;
        cancelTimer();
        changed(state);
    }

    async function flush() {
        cancelTimer();
        if (!state.dirty || state.saving || state.locked || state.conflict) return;

        if (!isOnline()) {
            state.error = Object.assign(new Error(
                'Sin conexión. Tu borrador sigue aquí. Vuelve a conectarte y pulsa Reintentar datos generales.',
            ), { offline: true });
            changed(state);
            return;
        }

        const attempt = pending ?? { version, payload: { ...read(), revision } };
        if (!attempt.payload.title.trim()) {
            state.error = Object.assign(new Error('Escribe un título para el cuestionario.'), { fields: ['title'] });
            changed(state);
            return;
        }

        state.saving = true;
        state.error = null;
        changed(state);
        try {
            const result = await save(pending ? { ...attempt.payload, reconcile: true } : attempt.payload);
            revision = result.revision;
            pending = null;
            // When the server still has the base revision, send the current draft next.
            state.dirty = result.reconciled === false || version !== attempt.version;
            confirmed(result.metadata);
        } catch (error) {
            cancelTimer();
            if (error.uncertain) pending = attempt;
            state.conflict = [409, 404].includes(error.status) || error.fields?.includes('revision') === true;
            if (error.fields?.includes('questionnaire')) state.locked = true;
            state.error = error;
        } finally {
            state.saving = false;
            changed(state);
            if (state.dirty && !state.locked && !state.error && !timer) await flush();
        }
    }

    function edit() {
        if (state.locked || state.conflict) return;
        version++;
        state.dirty = true;
        cancelTimer();
        if (!pending && !state.error?.offline) {
            state.error = null;
            timer = setTimeout(flush, delay);
        }
        changed(state);
    }

    return { state, edit, flush, lock, get revision() { return revision; } };
}

export function initializeBuilderTabs(builder) {
    const nav = document.querySelector('.builder-tabs');
    const tabs = ['questions-tab', 'settings-tab'].map(id => document.getElementById(id));
    const toolbar = builder.querySelector('.floating-toolbar');
    tabs[1].disabled = false;

    function select(tab) {
        for (const item of tabs) {
            const active = item === tab;
            item.tabIndex = active ? 0 : -1;
            item.setAttribute('aria-selected', String(active));
            item.classList.toggle('active', active);
            document.getElementById(item.getAttribute('aria-controls')).hidden = !active;
        }
        toolbar.hidden = tab !== tabs[0] || builder.dataset.contentLocked === 'true';
        builder.classList.toggle('settings-open', tab === tabs[1]);
    }

    for (const tab of tabs) tab.addEventListener('click', () => select(tab));
    nav.addEventListener('keydown', event => {
        if (!tabs.includes(event.target)) return;
        if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) return;
        event.preventDefault();
        const next = event.key === 'Home' ? tabs[0] : event.key === 'End' ? tabs[1]
            : tabs.find(tab => tab !== event.target);
        select(next);
        next.focus();
    });
    select(window.location.hash === '#configuracion' ? tabs[1] : tabs[0]);
}

export function initializeMetadataEditor(builder, { save, refresh, onLocked }) {
    const inputs = [...builder.querySelectorAll('[data-metadata-field]')];
    const feedback = builder.querySelector('#metadata-feedback');
    const errorText = builder.querySelector('#metadata-error');
    const retry = builder.querySelector('#metadata-retry');
    const recovery = builder.querySelector('#metadata-recovery');
    const badge = builder.querySelector('#metadata-visibility');
    const originalDescriptions = new Map(inputs.map(input => [input, input.getAttribute('aria-describedby')]));

    const read = () => Object.fromEntries(inputs.map(input => [
        input.dataset.metadataField, input.type === 'checkbox' ? input.checked : input.value,
    ]));

    const autosave = createMetadataAutosave({
        initialRevision: builder.dataset.metadataRevision,
        read,
        async save(payload) {
            const result = await save(payload);
            const metadata = result?.metadata;
            if (!/^[a-f0-9]{64}$/.test(result?.revision ?? '') ||
                typeof metadata?.title !== 'string' || typeof metadata.is_active !== 'boolean' ||
                !['private', 'assigned', 'public'].includes(metadata.visibility) ||
                ![metadata.description, metadata.instructions].every(value => value === null || typeof value === 'string') ||
                (payload.reconcile
                    ? typeof result.reconciled !== 'boolean' || (result.reconciled === false && result.revision !== payload.revision)
                    : result.reconciled !== null)) {
                throw Object.assign(new Error('El servidor no confirmó los datos generales. Reintenta para comprobar el resultado.'), { uncertain: true });
            }
            return result;
        },
        confirmed(metadata) {
            badge.textContent = { private: 'Privado', assigned: 'Personalizado', public: 'Público previsto' }[metadata.visibility];
        },
        changed(state) {
            const readOnly = state.locked || state.conflict;
            for (const input of inputs) {
                if (input.type === 'checkbox' || input.tagName === 'SELECT') input.disabled = readOnly;
                else input.readOnly = readOnly;
                const invalid = state.error?.fields?.includes(input.dataset.metadataField);
                const description = [originalDescriptions.get(input), invalid ? errorText.id : null].filter(Boolean).join(' ');
                if (description) input.setAttribute('aria-describedby', description);
                else input.removeAttribute('aria-describedby');
                if (invalid) input.setAttribute('aria-invalid', 'true');
                else input.removeAttribute('aria-invalid');
            }
            const message = state.error?.message ?? (state.dirty && state.locked
                ? 'Los datos generales quedaron bloqueados por asignaciones. Puedes copiar tu borrador.' : '');
            if (!message && document.activeElement === retry) inputs[0].focus();
            errorText.textContent = message;
            feedback.hidden = !message;
            retry.hidden = !message || readOnly || state.saving;
            recovery.hidden = !state.conflict;
            if (state.locked) onLocked();
            refresh();
        },
    });

    retry.addEventListener('click', () => autosave.flush());
    for (const input of inputs) {
        input.readOnly = false;
        input.disabled = false;
        input.addEventListener(input.type === 'checkbox' || input.tagName === 'SELECT' ? 'change' : 'input', autosave.edit);
    }
    return autosave;
}
