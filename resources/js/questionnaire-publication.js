export function createPublicationAction({ blocked, changed, failed }) {
    let busy = false;
    let review = false;

    return {
        get busy() { return busy; },
        get review() { return review; },
        async run(send, confirm) {
            if (busy || review || blocked()) return false;
            busy = true;
            changed();
            try {
                confirm(await send());
                return true;
            } catch (error) {
                review = Boolean(error.uncertain || error.status === 409);
                failed(error, review);
                return false;
            } finally {
                busy = false;
                changed();
            }
        },
    };
}

export function initializePublication(builder, { manifest, blocked, send, changed }) {
    const publish = document.querySelector('#publish-questionnaire');
    const archive = document.querySelector('#archive-questionnaire');
    if (!publish) return null;

    const state = builder.querySelector('#publication-state');
    const draft = builder.querySelector('#publication-draft');
    const message = builder.querySelector('#publication-message');
    const current = builder.querySelector('#publication-current');
    const audience = builder.querySelector('#published-audience');
    let lifecycle = builder.dataset.publicationRevision;
    let archived = builder.dataset.archived === 'true';
    let published = builder.dataset.published === 'true';
    let initiallyDiffers = builder.dataset.draftDiffers === 'true';
    let confirmed = JSON.stringify(manifest());
    const action = createPublicationAction({
        blocked,
        changed() {
            refresh();
            changed();
        },
        failed(error, review) {
            message.hidden = false;
            message.textContent = error.uncertain
                ? 'No se confirmó la operación. Consulta la versión vigente antes de repetirla.'
                : error.message;
            current.hidden = !review;
        },
    });
    const validDigest = value => typeof value === 'string' && /^[a-f0-9]{64}$/.test(value);
    const unconfirmed = () => Object.assign(new Error('No se confirmó el estado de publicación.'), { uncertain: true });

    function refresh() {
        const locked = builder.dataset.contentLocked === 'true';
        const disabled = action.busy || action.review || blocked();
        const dirty = !published || initiallyDiffers || JSON.stringify(manifest()) !== confirmed;
        const unsupportedAudience = builder.querySelector('#builder-audience').value === 'public';
        publish.hidden = locked;
        publish.disabled = locked || disabled || unsupportedAudience || !manifest().questions.length;
        archive.hidden = !published || archived;
        archive.disabled = disabled;
        draft.hidden = !dirty;
    }

    publish.addEventListener('click', () => {
        if (publish.disabled) return;
        const assigned = builder.querySelector('#builder-audience').value === 'assigned';
        const prompt = assigned ? '¿Publicar una versión para audiencia asignada?' : '¿Publicar una versión privada? Esta versión no se podrá asignar.';
        if (!window.confirm(prompt)) return;
        const snapshot = manifest();
        message.hidden = false;
        message.textContent = 'Publicando…';
        action.run(
            () => send(builder.dataset.publicationUrl, { lifecycle, manifest: snapshot }),
            result => {
                if (!validDigest(result?.lifecycle) || !Number.isInteger(result.number)
                    || !Number.isFinite(Date.parse(result.published_at)) || !['private', 'assigned'].includes(result.audience)) throw unconfirmed();
                lifecycle = result.lifecycle;
                archived = false;
                published = true;
                initiallyDiffers = false;
                confirmed = JSON.stringify(snapshot);
                const date = new Intl.DateTimeFormat('es', { dateStyle: 'short', timeStyle: 'short', timeZone: 'UTC' })
                    .format(new Date(result.published_at));
                state.textContent = `Publicación vigente · Versión ${result.number} · ${date} UTC`;
                audience.hidden = false;
                audience.textContent = `Audiencia publicada · ${result.audience === 'assigned' ? 'Personalizada o asignada' : 'Privada'}`;
                message.textContent = result.audience === 'assigned'
                    ? `Versión ${result.number} confirmada. Abre Gestionar asignaciones para seleccionar un perfil autorizado.`
                    : `Versión ${result.number} confirmada. Puedes consultarla en Historial.`;
            },
        );
    });

    archive.addEventListener('click', () => {
        if (archive.disabled || !window.confirm('¿Archivar la publicación vigente? Se conserva el historial y se impiden nuevas asignaciones.')) return;
        message.hidden = false;
        message.textContent = 'Archivando publicación…';
        action.run(
            () => send(builder.dataset.archiveUrl, { lifecycle }),
            result => {
                if (!validDigest(result?.lifecycle) || result.archived !== true) throw unconfirmed();
                lifecycle = result.lifecycle;
                archived = true;
                state.textContent = state.textContent.trim().replace('Publicación vigente', 'Publicación archivada');
                message.textContent = 'Publicación archivada.';
            },
        );
    });

    refresh();
    return { refresh, get busy() { return action.busy; } };
}
