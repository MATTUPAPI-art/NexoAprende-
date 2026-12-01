import { sendImageRequest } from './questionnaire-image-editor.js';
import { initializeBuilderTabs, initializeMetadataEditor } from './questionnaire-metadata-editor.js';
import { confirmStructure, createStructureCoordinator, moveQuestion } from './questionnaire-structure-editor.js';
import { initializePublication } from './questionnaire-publication.js';

document.addEventListener('DOMContentLoaded', () => {
    const builder = document.querySelector('#questionnaire-builder');

    if (!builder) return;
    initializeBuilderTabs(builder);
    if (builder.dataset.contentLocked === 'true') {
        initializePublication(builder, {
            manifest: () => ({ questions: [] }),
            blocked: () => false,
            changed: () => {},
            async send(url, payload) {
                let response;
                try {
                    response = await fetch(url, {
                        method: 'POST',
                        credentials: 'same-origin',
                        signal: AbortSignal.timeout(15000),
                        headers: {
                            Accept: 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        },
                        body: JSON.stringify(payload),
                    });
                } catch {
                    throw Object.assign(new Error('Sin confirmación.'), { uncertain: true });
                }
                const data = await response.json().catch(() => null);
                if (!response.ok) {
                    const message = [401, 419].includes(response.status)
                        ? 'La sesión expiró. Vuelve a iniciar sesión y recarga.'
                        : data?.message || 'No se pudo archivar.';
                    throw Object.assign(new Error(message), { status: response.status, uncertain: response.status >= 500 });
                }
                return data;
            },
        });
        return;
    }

    const container = document.querySelector('#questions-container');
    const addButton = document.querySelector('#add-question-button');
    const toolbarAddButton = document.querySelector('#toolbar-add-question');
    const toolbarImageButton = document.querySelector('#toolbar-question-image');
    const toolbarDuplicate = document.querySelector('#toolbar-duplicate-question');
    const toolbarUp = document.querySelector('#toolbar-move-up');
    const toolbarDown = document.querySelector('#toolbar-move-down');
    const structureFeedback = builder.querySelector('#structure-feedback');
    const structureMessage = builder.querySelector('#structure-message');
    const structureRecovery = builder.querySelector('#structure-recovery');
    const counter = document.querySelector('#question-counter');
    const status = document.querySelector('.save-status');

    let csrfToken = document
        .querySelector('meta[name="csrf-token"]')
        .getAttribute('content');

    const storeUrl = builder.dataset.storeUrl;

    const types = {
        written: 'Respuesta corta',
        long_text: 'Respuesta larga',
        single_choice: 'Selección única',
        multiple_choice: 'Selección múltiple',
        dropdown: 'Lista desplegable',
        image_choice: 'Selección de imágenes',
        linear_scale: 'Escala lineal',
        rating: 'Calificación',
        date: 'Fecha',
        time: 'Hora',
    };

    const choiceTypes = [
        'single_choice',
        'multiple_choice',
        'dropdown',
        'image_choice',
    ];

    const states = new Map();

    let structureRevision = builder.dataset.structureRevision;
    let csrfNeedsRefresh = false;
    let contentLocked = false;
    let metadataEditor = null;
    let publication = null;
    let selectedState = null;
    let draggedId = null;
    const structure = createStructureCoordinator({
        blocked: structureBlocked,
        changed() {
            states.forEach(state => setStructuralLock(state, state.saving, false));
            refreshStructureControls();
            refreshSaveStatus();
            if (!structure.busy && !structure.requiresReview && !contentLocked) {
                for (const state of states.values()) {
                    if (state.dirty && !state.timer && !state.error) persistQuestion(state);
                }
            }
        },
        failed(error, requiresReview) {
            if (error.fields?.includes('questionnaire')) lockContent();
            setStructureMessage(error.uncertain
                ? 'El servidor no confirmó la operación. Abre la versión actual antes de repetirla.'
                : error.message, true, requiresReview);
            if (requiresReview) structureRecovery.focus();
        },
    });

    function usesOptions(type) {
        return choiceTypes.includes(type);
    }

    function defaultSettings(type) {
        if (type === 'linear_scale') {
            return {
                min: 1,
                max: 5,
                min_label: '',
                max_label: '',
            };
        }

        if (type === 'rating') {
            return { stars: 5 };
        }

        return null;
    }

    function element(tag, className = '', text = '') {
        const node = document.createElement(tag);

        if (className) node.className = className;

        if (text !== '') node.textContent = text;

        return node;
    }

    function button(text, className, action) {
        const node = element('button', className, text);

        node.type = 'button';
        node.addEventListener('click', action);

        return node;
    }

    function setStatus(message, state = 'success') {
        status.textContent = message;
        status.dataset.state = state;
    }

    function refreshSaveStatus() {
        publication?.refresh();
        const items = [...states.values()];

        if (publication?.busy) {
            setStatus('Guardando publicación…', 'saving');
            return;
        }

        if (structure.busy) {
            setStatus('Organizando preguntas…', 'saving');
            return;
        }

        if (items.some(state => state.mediaBusy)) {
            setStatus('Guardando imagen…', 'saving');
            return;
        }

        if (metadataEditor?.state.saving || items.some(state => state.saving)) {
            setStatus('Guardando cambios...', 'saving');
            return;
        }

        if (contentLocked) {
            setStatus('Contenido bloqueado por asignaciones', 'error');
            return;
        }

        if (structure.requiresReview) {
            setStatus('Revisa la versión actual del cuestionario.', 'error');
            return;
        }

        if (items.some(state => state.mediaUnconfirmed)) {
            setStatus('Hay un cambio de imagen sin confirmar', 'error');
            return;
        }

        if (metadataEditor?.state.conflict || items.some(state => state.conflict)) {
            setStatus('Hay un conflicto de edición. Revisa la versión actual.', 'error');
            return;
        }

        if (metadataEditor?.state.error || items.some(state => state.error)) {
            setStatus('Hay cambios sin guardar', 'error');
            return;
        }

        if (metadataEditor?.state.dirty || items.some(state => state.dirty)) {
            setStatus('Cambios pendientes...', 'saving');
            return;
        }

        setStatus('Guardado en el servidor');
    }

    function lockContent() {
        if (contentLocked) return;
        contentLocked = true;
        builder.dataset.contentLocked = 'true';
        builder.querySelector('.floating-toolbar').hidden = true;
        addButton.disabled = true;
        toolbarAddButton.disabled = true;
        states.forEach(item => setStructuralLock(item, item.saving));
        if (metadataEditor && !metadataEditor.state.locked) metadataEditor.lock();
    }

    function selectQuestion(card) {
        selectedState = states.get(card?.dataset.questionId) ?? null;
        refreshStructureControls();
        container.querySelectorAll('.question-card')
            .forEach(item => {
                item.classList.toggle(
                    'is-selected',
                    item === card
                );
            });
    }

    function validImageVersion(version) {
        return version === null || (typeof version === 'string' && /^[a-f0-9]{64}$/.test(version));
    }

    function refreshImageToolbar() {
        toolbarImageButton.disabled = !selectedState || imageBlocked(selectedState);
    }

    function imageBlocked(state) {
        return publication?.busy || structure.busy || contentLocked || state.conflict || state.saving ||
            Boolean(state.pendingSave) || state.mediaBusy || state.mediaUnconfirmed;
    }

    function updateCounter() {
        const cards = container.querySelectorAll('.question-card');

        counter.textContent = `${cards.length} ${
            cards.length === 1 ? 'pregunta' : 'preguntas'
        }`;

        cards.forEach((card, index) => {
            const label = card.querySelector(
                '.question-top .section-label'
            );

            if (label) {
                label.textContent = `Pregunta ${index + 1}`;
            }
            const controls = states.get(card.dataset.questionId)?.structureControls;
            if (controls) {
                controls.duplicate.setAttribute('aria-label', `Duplicar pregunta ${index + 1}`);
                controls.remove.setAttribute('aria-label', `Eliminar pregunta ${index + 1}`);
                controls.up.setAttribute('aria-label', `Subir pregunta ${index + 1}`);
                controls.down.setAttribute('aria-label', `Bajar pregunta ${index + 1}`);
            }
        });
    }

    function orderIds() {
        return [...container.querySelectorAll('.question-card')].map(card => card.dataset.questionId);
    }

    function structureBlocked() {
        return publication?.busy || contentLocked || [...states.values()].some(state => state.saving || state.mediaBusy);
    }

    function sourceUnavailable(state) {
        return !state || state.conflict || state.mediaUnconfirmed || Boolean(state.pendingSave);
    }

    function refreshStructureControls() {
        const ids = orderIds();
        const blocked = structure.busy || structure.requiresReview || structureBlocked();
        addButton.disabled = blocked;
        toolbarAddButton.disabled = blocked;
        for (const state of states.values()) {
            const { duplicate, remove, up, down, handle } = state.structureControls;
            const index = ids.indexOf(state.id);
            duplicate.disabled = blocked || sourceUnavailable(state);
            remove.disabled = duplicate.disabled;
            up.disabled = blocked || index <= 0;
            down.disabled = blocked || index < 0 || index >= ids.length - 1;
            handle.draggable = !blocked && ids.length > 1;
        }
        toolbarDuplicate.disabled = selectedState?.structureControls.duplicate.disabled ?? true;
        toolbarUp.disabled = selectedState?.structureControls.up.disabled ?? true;
        toolbarDown.disabled = selectedState?.structureControls.down.disabled ?? true;
        refreshImageToolbar();
    }

    function setStructureMessage(message, error = false, requiresReview = false) {
        structureFeedback.hidden = false;
        structureFeedback.dataset.error = String(error);
        structureMessage.textContent = message;
        structureRecovery.hidden = !requiresReview;
    }

    function applyOrder(expected, result) {
        const revision = confirmStructure(result.structure, expected);
        for (const [index, id] of expected.entries()) {
            const card = states.get(id).card;
            const current = container.children[index];
            if (card !== current) container.insertBefore(card, current ?? null);
        }
        structureRevision = revision;
        updateCounter();
    }

    function focusQuestion(state, scroll = false) {
        selectQuestion(state?.card ?? null);
        if (!state) {
            addButton.focus();
            return;
        }
        if (scroll) state.card.scrollIntoView({
            block: 'nearest',
            behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
        });
        state.textarea.focus({ preventScroll: scroll });
    }

    function setError(state, message = '', fields = []) {
        state.error = message;

        state.errorElement.textContent = message;
        state.errorElement.hidden = !message;

        state.retryButton.hidden = !message || state.conflict || contentLocked;

        state.card.querySelectorAll('[data-field]').forEach(control => {
            const invalid = fields.some(field => {
                const name = field.replace(/^option_ids(?=\.|$)/, 'options');
                return name === control.dataset.field || control.dataset.field.startsWith(name + '.');
            });
            if (invalid) {
                control.setAttribute('aria-invalid', 'true');
                control.setAttribute('aria-describedby', state.errorElement.id);
            } else {
                control.removeAttribute('aria-invalid');
                control.removeAttribute('aria-describedby');
            }
        });

        refreshSaveStatus();
    }

    async function refreshCsrfToken() {
        if (csrfNeedsRefresh) {
            const page = await fetch(window.location.href, {
                credentials: 'same-origin',
                cache: 'no-store',
                signal: AbortSignal.timeout(15000),
            }).catch(() => null);
            const template = document.createElement('template');
            if (page?.ok && !page.redirected) template.innerHTML = await page.text().catch(() => '');
            const token = template.content.querySelector('meta[name="csrf-token"]')?.content;
            if (!token || template.content.querySelector('#questionnaire-builder')?.dataset.questionnaireId !== builder.dataset.questionnaireId) {
                throw new Error('Inicia sesión en otra pestaña y vuelve a reintentar aquí.');
            }
            csrfToken = token;
            csrfNeedsRefresh = false;
        }

    }

    async function requestJson(url, method, payload) {
        await refreshCsrfToken();
        let response;
        try {
            response = await fetch(url, {
            method,
            credentials: 'same-origin',
            signal: AbortSignal.timeout(15000),

            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },

            body: JSON.stringify(payload),
            });
        } catch {
            throw Object.assign(new Error('No se recibió confirmación. Revisa la conexión y reintenta.'), {
                uncertain: true,
            });
        }

        const data = await response.json().catch(() => null);

        if (!response.ok) {
            const validationMessage = data?.errors
                ? [...new Set(Object.values(data.errors).flat())].join(' ')
                : '';

            if (response.status === 419 || response.status === 401) {
                csrfNeedsRefresh = true;
                throw new Error(
                    'La sesión expiró. Inicia sesión en otra pestaña y conserva aquí tu borrador.'
                );
            }

            const uncertain = response.status >= 500 || response.status === 408;
            const message = uncertain
                ? 'El servidor no confirmó el guardado. Intenta de nuevo.'
                : validationMessage || data?.message || 'No se pudo completar la operación.';
            throw Object.assign(new Error(message), {
                status: response.status,
                fields: Object.keys(data?.errors ?? {}),
                uncertain,
            });
        }

        return data;
    }

    async function request(url, method, payload) {
        const data = await requestJson(url, method, payload);
        if (!Number.isSafeInteger(data?.question?.id) ||
            !Array.isArray(data.question.options) ||
            !/^[a-f0-9]{64}$/.test(data.revision ?? '')) {
            throw Object.assign(new Error('El servidor no confirmó el guardado.'), { uncertain: true });
        }

        return data;
    }

    function scheduleSave(state, delay = 900) {
        if (contentLocked || state.conflict || state.mediaBusy || state.mediaUnconfirmed) return;
        clearTimeout(state.timer);

        state.dirty = true;
        state.version++;

        if (state.pendingSave) return;
        setError(state);

        state.timer = setTimeout(() => {
            state.timer = null;
            persistQuestion(state);
        }, delay);

        refreshSaveStatus();
    }

    function setStructuralLock(state, locked, refresh = true) {
        const readOnly = state.conflict || contentLocked || state.mediaBusy || state.mediaUnconfirmed || structure.busy || Boolean(publication?.busy);
        const blocked = locked || Boolean(state.pendingSave) || readOnly;
        state.typeSelect.disabled = blocked;
        state.textarea.readOnly = readOnly;
        state.required.disabled = readOnly;
        state.answerArea.querySelectorAll('input').forEach(node => { node.readOnly = readOnly; });
        state.answerArea.querySelectorAll('select').forEach(node => { node.disabled = readOnly; });
        state.retryButton.hidden = !state.error || readOnly;
        state.recoveryLink.hidden = !(state.conflict || state.mediaUnconfirmed);

        state.answerArea
            .querySelectorAll('button')
            .forEach(node => {
                node.disabled = blocked || node.dataset.limit === 'true';
            });
        if (state.questionImage) state.questionImage.setDisabled(imageBlocked(state));
        if (refresh) refreshStructureControls();
    }

    async function persistQuestion(state, duringStructure = false) {
        if ((structure.busy && !duringStructure) || state.saving || !state.dirty ||
            state.conflict || contentLocked || state.mediaUnconfirmed) return;

        const text = state.textarea.value.trim();

        if (!state.pendingSave && !text) {
            setError(state, 'Escribe el texto de la pregunta.', ['question_text']);
            return;
        }

        if (
            !state.pendingSave && usesOptions(state.type) &&
            (
                state.options.length < 2 ||
                state.options.some(option => !option.text.trim())
            )
        ) {
            setError(
                state,
                'Completa al menos dos opciones sin dejar campos vacíos.',
                state.options.flatMap((option, index) => option.text.trim() ? [] : [`options.${index}`])
            );

            return;
        }

        const options = usesOptions(state.type) ? state.options.slice() : [];
        const reconcile = Boolean(state.pendingSave);
        const attempt = state.pendingSave ?? {
            version: state.version,
            options,
            payload: {
                revision: state.revision,
                question_text: text,
                question_type: state.type,
                is_required: state.required.checked,
                options: options.map(option => option.text.trim()),
                option_ids: options.map(option => option.id ?? null),
                settings: state.settings ? { ...state.settings } : null,
            },
        };

        state.saving = true;

        setStructuralLock(state, true);

        refreshSaveStatus();

        try {
            const { question, revision, media } = await request(
                state.updateUrl,
                'PUT',
                reconcile ? { ...attempt.payload, reconcile: true } : attempt.payload
            );

            const serverOptions = question.options;
            if (String(question.id) !== state.id || !media || !validImageVersion(media.question) ||
                !media.options ||
                question.question_type !== attempt.payload.question_type ||
                question.is_required !== attempt.payload.is_required ||
                serverOptions.length !== attempt.options.length ||
                serverOptions.some((option, index) =>
                    !Number.isSafeInteger(option.id) ||
                    !validImageVersion(media.options[option.id]) ||
                    (attempt.options[index].id !== null && option.id !== attempt.options[index].id))) {
                throw Object.assign(new Error('No se pudieron confirmar las opciones guardadas.'), { uncertain: true });
            }

            attempt.options.forEach((option, index) => {
                option.id = serverOptions[index].id;
                syncImage(state, option, option, media.options[option.id], option.imageControl);
            });
            syncImage(state, state, null, media.question, state.questionImage);

            state.revision = revision;
            state.pendingSave = null;

            if (state.version === attempt.version) {
                state.dirty = false;
            }

            if (document.activeElement === state.retryButton) state.textarea.focus();
            setError(state);

        } catch (error) {
            state.dirty = true;
            clearTimeout(state.timer);
            state.timer = null;
            if (error.uncertain) state.pendingSave = attempt;
            if (error.status === 409 || error.status === 404) {
                state.conflict = true;
                state.pendingSave = null;
            }
            if (error.fields?.includes('questionnaire')) {
                lockContent();
            }
            const message = error.status === 404
                ? 'La pregunta ya no está disponible. Copia tus cambios antes de recargar.'
                : error.message;
            setError(state, message, error.fields);

        } finally {
            state.saving = false;

            setStructuralLock(state, false);

            refreshSaveStatus();

            if (
                state.dirty &&
                !state.error &&
                state.version !== attempt.version &&
                !state.timer
            ) {
                persistQuestion(state);
            }
        }
    }

    function imageUrl(state, option) {
        return (option ? builder.dataset.optionImageUrl : builder.dataset.questionImageUrl)
            .replace('__question__', state.id)
            .replace('__option__', String(option?.id));
    }

    function syncImage(state, target, option, version, view) {
        const url = version ? `${imageUrl(state, option)}?v=${version}` : null;
        if (url !== target.imageUrl) {
            target.imageUrl = url;
            view?.update();
        }
    }

    function imageControl(state, target, label, option = null) {
        const group = element('div', 'editor-image-control');
        group.setAttribute('role', 'group');
        group.setAttribute('aria-label', label);

        const image = element('img', option ? 'option-image' : 'question-image');
        image.alt = option ? `Imagen de ${label.toLowerCase()}` : 'Imagen de apoyo de la pregunta';
        image.hidden = true;
        image.loading = 'lazy';
        const input = element('input');
        input.type = 'file';
        input.accept = 'image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp';
        input.hidden = true;
        input.setAttribute('aria-label', `Seleccionar imagen para ${label.toLowerCase()}`);

        const statusText = element('p', 'image-status');
        statusText.id = `image-status-${state.id}-${label.replace(/[^0-9]/g, '') || 'question'}`;
        statusText.setAttribute('role', 'status');
        const progress = element('progress', 'image-progress');
        progress.max = 1;
        progress.hidden = true;
        progress.setAttribute('aria-label', `Estado de carga de ${label.toLowerCase()}`);
        const choose = button('Agregar imagen', 'image-action', () => input.click());
        const remove = button('Eliminar imagen', 'image-action image-action-danger', () => {
            if (imageBlocked(state)) return;
            if (window.confirm(`¿Eliminar la imagen de ${label.toLowerCase()}?`)) {
                changeImage(state, target, option, null, view);
            }
        });
        for (const control of [choose, remove]) {
            control.setAttribute('aria-describedby', statusText.id);
        }
        remove.setAttribute('aria-label', `Eliminar imagen de ${label.toLowerCase()}`);

        const view = {
            element: group,
            choose,
            open: () => input.click(),
            setDisabled(disabled) {
                choose.disabled = disabled;
                remove.disabled = disabled;
                input.disabled = disabled;
            },
            preview(url) {
                image.hidden = !url;
                if (url && image.getAttribute('src') !== url) image.src = url;
                if (!url) image.removeAttribute('src');
            },
            update() {
                this.preview(target.imageUrl);
                choose.textContent = target.imageUrl ? 'Reemplazar imagen' : 'Agregar imagen';
                choose.setAttribute('aria-label', `${choose.textContent} de ${label.toLowerCase()}`);
                remove.hidden = !target.imageUrl;
            },
            message(text, error = false) {
                statusText.textContent = text;
                statusText.dataset.error = String(error);
            },
            progress(value) {
                progress.hidden = value === null;
                if (typeof value === 'number') progress.value = value;
                else progress.removeAttribute('value');
            },
        };

        input.addEventListener('change', () => {
            const file = input.files[0];
            input.value = '';
            if (file) changeImage(state, target, option, file, view);
        });

        const actions = element('div', 'image-actions');
        actions.append(choose, remove);
        group.append(image, input, actions, progress, statusText);
        view.update();
        view.message('JPG, PNG o WebP estático · Hasta 5 MB');
        return view;
    }

    async function changeImage(state, target, option, file, view) {
        if (imageBlocked(state)) {
            if (state.saving) view.message('Espera a que se guarde la pregunta y selecciona el archivo otra vez.', true);
            return;
        }
        if (file && file.size > 5 * 1024 * 1024) {
            view.message('La imagen supera los 5 MB.', true);
            return;
        }
        if (file && !['image/jpeg', 'image/png', 'image/webp'].includes(file.type) &&
            (file.type || !/\.(jpe?g|png|webp)$/i.test(file.name))) {
            view.message('Selecciona un archivo JPG, PNG o WebP.', true);
            return;
        }

        state.mediaBusy = true;
        setStructuralLock(state, true);
        refreshSaveStatus();
        clearTimeout(state.timer);
        state.timer = null;

        let temporaryUrl;
        try {
            if (state.dirty) {
                view.message('Guardando la pregunta antes de cambiar su imagen…');
                await persistQuestion(state);
            }
            if (state.dirty || state.conflict || contentLocked ||
                (option && (!state.options.includes(option) || !Number.isSafeInteger(option.id)))) {
                view.message(state.conflict
                    ? 'La imagen no se envió porque la pregunta cambió en otra sesión.'
                    : 'Corrige o reintenta el guardado de la pregunta antes de cambiar su imagen.', true);
                return;
            }

            await refreshCsrfToken();
            const url = imageUrl(state, option);

            if (file) {
                temporaryUrl = URL.createObjectURL(file);
                view.preview(temporaryUrl);
                view.progress(undefined);
            }
            view.message(file ? 'Subiendo imagen…' : 'Eliminando imagen…');
            const result = await sendImageRequest(url, file ? 'POST' : 'DELETE', state.revision, file, csrfToken, progress => {
                view.progress(progress);
                view.message(progress < 1 ? `Subiendo imagen · ${Math.round(progress * 100)} %` : 'Procesando imagen…');
            });
            if (String(result.question_id) !== state.id || (option && result.option_id !== option.id) ||
                (file ? result.image_url !== url || !/^[a-f0-9]{64}$/.test(result.image_version ?? '')
                    : result.image_url !== null || result.image_version !== null)) {
                throw Object.assign(new Error('No se confirmó el cambio de imagen. Recarga para verificarlo.'), { uncertain: true });
            }

            state.revision = result.revision;
            syncImage(state, target, option, result.image_version, view);
            view.message(file ? 'Imagen guardada.' : 'Imagen eliminada.');
        } catch (error) {
            if (error.status === 401 || error.status === 419) csrfNeedsRefresh = true;
            if (error.errors?.questionnaire) lockContent();
            if ([404, 409].includes(error.status) || error.errors?.revision) {
                state.conflict = true;
            } else if (error.uncertain) {
                state.mediaUnconfirmed = true;
            }
            view.message(error.message, true);
        } finally {
            view.update();
            view.progress(null);
            if (temporaryUrl) URL.revokeObjectURL(temporaryUrl);
            state.mediaBusy = false;
            if (contentLocked) {
                addButton.disabled = true;
                toolbarAddButton.disabled = true;
                states.forEach(item => setStructuralLock(item, item.saving));
            } else {
                setStructuralLock(state, false);
            }
            refreshSaveStatus();
            if (!view.choose.disabled && document.activeElement === document.body) view.choose.focus();
        }
    }

    function renderOptions(state) {
        const area = state.answerArea;

        const optionsContainer = element(
            'div',
            'question-options'
        );

        if (state.type === 'image_choice') {
            optionsContainer.classList.add('image-options');
        }

        state.options.forEach((option, index) => {
            const row = element('div', 'option-row');

            const marker = element(
                'span',
                'option-marker',
                state.type === 'multiple_choice'
                    ? '□'
                    : state.type === 'dropdown'
                        ? `${index + 1}.`
                        : '○'
            );

            marker.setAttribute('aria-hidden', 'true');

            const content = element('div', 'option-content');

            const input = element('input', 'builder-option-input');

            input.type = 'text';
            input.dataset.field = `options.${index}`;
            input.maxLength = 255;
            input.value = option.text;
            input.placeholder = `Opción ${index + 1}`;

            input.setAttribute(
                'aria-label',
                `Opción ${index + 1}`
            );

            input.addEventListener('input', () => {
                option.text = input.value;
                scheduleSave(state);
            });

            content.append(input);

            option.imageControl = imageControl(state, option, `Opción ${index + 1}`, option);
            content.append(option.imageControl.element);

            const removeButton = button(
                '×',
                'option-remove',
                () => {
                    if (state.options.length <= 2) {
                        return;
                    }

                    if (
                        option.imageUrl &&
                        !confirm(
                            'Esta opción contiene una imagen. '
                            + '¿Deseas eliminarla también?'
                        )
                    ) {
                        return;
                    }

                    state.options.splice(index, 1);

                    renderAnswer(state);
                    state.answerArea.querySelectorAll('.builder-option-input')[
                        Math.min(index, state.options.length - 1)
                    ]?.focus();

                    scheduleSave(state, 100);
                }
            );

            removeButton.setAttribute(
                'aria-label',
                `Eliminar opción ${index + 1}`
            );
            removeButton.dataset.limit = String(state.options.length <= 2);

            row.append(marker, content, removeButton);

            optionsContainer.append(row);
        });

        area.append(optionsContainer);

        const addOption = button(
            '+ Agregar opción',
            'add-option-button',
            () => {
                if (state.options.length >= 10) return;

                state.options.push({
                    id: null,
                    text: `Opción ${state.options.length + 1}`,
                    imageUrl: null,
                });

                renderAnswer(state);
                state.answerArea.querySelector('.option-row:last-child input')?.focus();

                scheduleSave(state, 100);
            }
        );
        addOption.dataset.limit = String(state.options.length >= 10);

        area.append(addOption);

        if (state.options.length >= 10) {
            const notice = element(
                'p',
                'builder-help',
                'Máximo de 10 opciones alcanzado.'
            );

            area.append(notice);
        }

    }

    function settingsSelect(
        state,
        label,
        key,
        values,
        redraw
    ) {
        const wrapper = element('label', 'settings-field');

        wrapper.append(element('span', '', label));

        const select = element('select', 'builder-select');
        select.dataset.field = `settings.${key}`;

        values.forEach(value => {
            const option = element(
                'option',
                '',
                String(value)
            );

            option.value = String(value);

            select.append(option);
        });

        select.value = String(state.settings[key]);

        select.addEventListener('change', () => {
            state.settings[key] = Number(select.value);

            redraw();

            scheduleSave(state, 100);
        });

        wrapper.append(select);

        return wrapper;
    }

    function settingsInput(state, label, key) {
        const wrapper = element('label', 'settings-field');

        wrapper.append(element('span', '', label));

        const input = element('input', 'builder-option-input');
        input.dataset.field = `settings.${key}`;

        input.type = 'text';
        input.maxLength = 100;
        input.value = state.settings[key] ?? '';

        input.addEventListener('input', () => {
            state.settings[key] = input.value;

            scheduleSave(state);
        });

        wrapper.append(input);

        return wrapper;
    }

    function renderScale(state) {
        const controls = element('div', 'settings-grid');

        const preview = element('div', 'scale-preview');

        function redraw() {
            preview.replaceChildren();

            for (
                let number = state.settings.min;
                number <= state.settings.max;
                number++
            ) {
                const item = element('div', 'scale-item');

                item.append(
                    element('span', '', String(number)),
                    element('span', '', '○')
                );

                preview.append(item);
            }
        }

        controls.append(
            settingsSelect(
                state,
                'Valor mínimo',
                'min',
                [0, 1],
                redraw
            ),

            settingsSelect(
                state,
                'Valor máximo',
                'max',
                [2, 3, 4, 5, 6, 7, 8, 9, 10],
                redraw
            ),

            settingsInput(
                state,
                'Etiqueta inicial',
                'min_label'
            ),

            settingsInput(
                state,
                'Etiqueta final',
                'max_label'
            )
        );

        state.answerArea.append(controls, preview);

        redraw();
    }

    function renderRating(state) {
        const preview = element('div', 'rating-preview');

        function redraw() {
            preview.textContent = '☆ '.repeat(
                state.settings.stars
            );
        }

        const control = settingsSelect(
            state,
            'Cantidad de estrellas',
            'stars',
            [3, 4, 5, 6, 7, 8, 9, 10],
            redraw
        );

        state.answerArea.append(control, preview);

        redraw();
    }

    function renderAnswer(state) {
        const area = state.answerArea;

        area.replaceChildren();

        if (usesOptions(state.type)) {
            renderOptions(state);

        } else if (state.type === 'linear_scale') {
            renderScale(state);

        } else if (state.type === 'rating') {
            renderRating(state);

        } else {
            const labels = {
                written: 'Respuesta corta',
                long_text: 'Respuesta larga',
                date: 'dd/mm/aaaa',
                time: 'hh:mm',
            };

            const placeholder = element(
                'div',
                'answer-placeholder',
                labels[state.type] ?? 'Respuesta corta'
            );

            if (state.type === 'long_text') {
                placeholder.classList.add('long');
            }

            area.append(placeholder);
        }

        setStructuralLock(state, state.saving);
    }

    function changeType(state, nextType) {
        if (state.saving) {
            state.typeSelect.value = state.type;
            return;
        }

        if (nextType === state.type) return;

        if (
            usesOptions(state.type) &&
            !usesOptions(nextType)
        ) {
            const accepted = confirm(
                'Cambiar el tipo eliminará las opciones '
                + 'y sus imágenes cuando se guarde. '
                + '¿Deseas continuar?'
            );

            if (!accepted) {
                state.typeSelect.value = state.type;
                return;
            }

            state.options = [];
        }

        if (
            usesOptions(nextType) &&
            !usesOptions(state.type)
        ) {
            state.options = [
                {
                    id: null,
                    text: 'Opción 1',
                    imageUrl: null,
                },
                {
                    id: null,
                    text: 'Opción 2',
                    imageUrl: null,
                },
            ];
        }

        state.type = nextType;

        state.settings = defaultSettings(nextType);

        renderAnswer(state);

        scheduleSave(state, 100);
    }

    function initializeCard(card, media = null) {
        const id = card.dataset.questionId;

        const textarea = card.querySelector('.question-text');
        textarea.dataset.field = 'question_text';

        const required = card.querySelector(
            '.required-switch input'
        );
        required.dataset.field = 'is_required';

        const currentType = card.dataset.questionType;

        const existingOptions = JSON.parse(
            card.dataset.options || '[]'
        );

        const existingSettings = JSON.parse(
            card.dataset.settings || 'null'
        );

        const options = existingOptions.map(option => {
            const row = card.querySelector(
                `.option-row[data-option-id="${option.id}"]`
            );

            return {
                id: option.id,
                text: option.text,
                imageUrl: row
                    ?.querySelector('.option-image')
                    ?.getAttribute('src') ?? null,
            };
        });

        const typeSelect = element(
            'select',
            'builder-select question-type-select'
        );
        typeSelect.dataset.field = 'question_type';

        typeSelect.setAttribute(
            'aria-label',
            'Tipo de pregunta'
        );

        Object.entries(types).forEach(([value, label]) => {
            const option = element('option', '', label);

            option.value = value;

            typeSelect.append(option);
        });

        typeSelect.value = currentType;

        card.querySelector('.question-type')
            .replaceWith(typeSelect);

        card.querySelectorAll(
            '.question-options, '
            + '.answer-placeholder, '
            + '.scale-preview, '
            + '.scale-labels, '
            + '.rating-preview'
        ).forEach(node => node.remove());

        const answerArea = element('div', 'answer-area');

        const errorElement = element('p', 'builder-error');
        errorElement.id = `question-error-${id}`;

        errorElement.hidden = true;
        errorElement.setAttribute('role', 'alert');

        const footer = card.querySelector('.question-footer');
        const initialQuestionImage = card.querySelector('.question-image');

        const state = {
            id,
            card,
            textarea,
            required,
            typeSelect,
            answerArea,
            errorElement,

            updateUrl: card.dataset.updateUrl,

            type: currentType,
            revision: card.dataset.revision,
            pendingSave: null,
            conflict: false,
            mediaBusy: false,
            mediaUnconfirmed: false,
            imageUrl: initialQuestionImage?.getAttribute('src') ?? null,

            settings:
                existingSettings ??
                defaultSettings(currentType),

            options,

            version: 0,
            dirty: false,
            saving: false,
            error: '',
            timer: null,
        };

        const retryButton = button(
            'Reintentar guardado',
            'retry-save-button',
            () => {
                clearTimeout(state.timer);

                state.timer = null;

                persistQuestion(state);
            }
        );

        retryButton.hidden = true;

        state.retryButton = retryButton;
        const recoveryLink = element('a', 'btn btn-secondary', 'Abrir versión actual en otra pestaña');
        recoveryLink.href = window.location.href;
        recoveryLink.target = '_blank';
        recoveryLink.rel = 'noopener';
        recoveryLink.hidden = true;
        state.recoveryLink = recoveryLink;
        if (media) {
            syncImage(state, state, null, media.question);
            for (const option of options) syncImage(state, option, option, media.options[option.id]);
        }
        state.questionImage = imageControl(state, state, 'Pregunta');
        initialQuestionImage?.remove();
        const duplicate = footer.querySelector('[data-structure-action="duplicate"]');
        const remove = footer.querySelector('[data-structure-action="delete"]');
        duplicate.addEventListener('click', () => duplicateQuestion(state));
        remove.addEventListener('click', () => removeQuestion(state));
        const up = button('↑ Subir', 'icon-button', () => moveBy(state, -1));
        const down = button('↓ Bajar', 'icon-button', () => moveBy(state, 1));
        footer.prepend(up, down);
        state.structureControls = { duplicate, remove, up, down, handle: card.querySelector('.drag-handle') };

        footer.before(
            state.questionImage.element,
            answerArea,
            errorElement,
            retryButton,
            recoveryLink
        );

        states.set(id, state);

        textarea.readOnly = false;
        required.disabled = false;

        textarea.addEventListener('input', () => {
            scheduleSave(state);
        });

        required.addEventListener('change', () => {
            scheduleSave(state, 100);
        });

        typeSelect.addEventListener('change', () => {
            changeType(state, typeSelect.value);
        });

        renderAnswer(state);

        return state;
    }

    function renderQuestion(question, revision) {
        const card = element(
            'article',
            'builder-card question-card'
        );

        card.dataset.questionId = question.id;
        card.dataset.revision = revision;

        card.dataset.updateUrl =
            `${storeUrl.replace(/\/$/, '')}/${question.id}`;

        card.dataset.questionType = question.question_type;

        card.dataset.settings = JSON.stringify(
            question.settings ?? null
        );

        card.dataset.options = JSON.stringify(
            (question.options ?? []).map(option => ({
                id: option.id,
                text: option.option_text,
            }))
        );

        card.innerHTML = `
            <div class="drag-handle" aria-hidden="true" title="Arrastra para reordenar">
                ⠿ Arrastrar
            </div>

            <div class="question-top">
                <span class="section-label">
                    Nueva pregunta
                </span>

                <span class="question-type">
                    Respuesta corta
                </span>
            </div>

            <div class="question-main">
                <label class="sr-only">
                    Texto de la pregunta
                </label>

                <textarea
                    class="question-text"
                    maxlength="1000"
                    placeholder="Escribe tu pregunta"
                    required
                ></textarea>
            </div>

            <footer class="question-footer">
                <button
                    class="icon-button"
                    data-structure-action="duplicate"
                    type="button"
                    disabled
                >
                    Duplicar
                </button>

                <button
                    class="icon-button"
                    data-structure-action="delete"
                    type="button"
                    disabled
                >
                    Eliminar
                </button>

                <span class="footer-divider"></span>

                <label class="required-switch">
                    Obligatoria

                    <input type="checkbox">
                </label>
            </footer>
        `;

        const textarea = card.querySelector('.question-text');

        textarea.id = `question-${question.id}`;

        textarea.value = question.question_text;

        card.querySelector('.question-main label')
            .htmlFor = textarea.id;

        card.querySelector('.required-switch input')
            .checked = Boolean(question.is_required);

        return card;
    }

    function insertQuestion(result, index) {
        const { question, revision, media } = result;
        const id = String(question.id);
        const expected = orderIds();
        if (states.has(id) || !Object.hasOwn(types, question.question_type) ||
            typeof question.question_text !== 'string' || !validImageVersion(media?.question) ||
            question.options.some(option => !Number.isSafeInteger(option?.id)
                || !validImageVersion(media?.options?.[option.id]))) {
            throw Object.assign(new Error('No se confirmó la pregunta nueva.'), { uncertain: true });
        }
        expected.splice(index, 0, id);
        confirmStructure(result.structure, expected);

        const card = renderQuestion(question, revision);
        container.querySelector('#empty-questions')?.remove();
        container.append(card);
        const state = initializeCard(card, media);
        applyOrder(expected, result);
        return state;
    }

    async function prepareSource(state, message) {
        if (sourceUnavailable(state) || !states.has(state.id)) return false;
        setStructureMessage(message);
        if (state.dirty) {
            clearTimeout(state.timer);
            state.timer = null;
            await persistQuestion(state, true);
        }
        if (state.dirty || sourceUnavailable(state) || contentLocked) {
            setStructureMessage('La operación se canceló. Revisa el guardado de la pregunta e inténtalo de nuevo.', true);
            return false;
        }
        return true;
    }

    async function createQuestion() {
        let created;
        const ok = await structure.run({
            prepare() {
                setStructureMessage('Agregando pregunta…');
                return true;
            },
            send: () => request(storeUrl, 'POST', {
                question_text: 'Pregunta sin título',
                question_type: 'written',
                is_required: false,
                options: [],
                structure_revision: structureRevision,
            }),
            confirm(result) {
                created = insertQuestion(result, orderIds().length);
                setStructureMessage('Pregunta agregada.');
            },
        });
        if (ok) focusQuestion(created, true);
    }

    async function duplicateQuestion(state) {
        let created;
        const ok = await structure.run({
            prepare: () => prepareSource(state, 'Duplicando pregunta…'),
            send: () => request(builder.dataset.duplicateUrl.replace('__question__', state.id), 'POST', {
                revision: state.revision,
                structure_revision: structureRevision,
            }),
            confirm(result) {
                created = insertQuestion(result, orderIds().indexOf(state.id) + 1);
                setStructureMessage('Pregunta duplicada.');
            },
        });
        if (ok) focusQuestion(created, true);
    }

    async function removeQuestion(state) {
        if (structure.busy || structure.requiresReview || structureBlocked() || sourceUnavailable(state)) return;
        if (!window.confirm('¿Eliminar esta pregunta y su contenido? Esta acción es permanente.')) return;

        let next;
        const ok = await structure.run({
            prepare: () => prepareSource(state, 'Eliminando pregunta…'),
            send: () => requestJson(state.updateUrl, 'DELETE', {
                revision: state.revision,
                structure_revision: structureRevision,
            }),
            confirm(result) {
                const ids = orderIds();
                const index = ids.indexOf(state.id);
                const remaining = ids.filter(id => id !== state.id);
                confirmStructure(result?.structure, remaining);
                if (String(result.question_id) !== state.id) {
                    throw Object.assign(new Error('No se confirmó qué pregunta se eliminó.'), { uncertain: true });
                }

                states.delete(state.id);
                state.card.remove();
                applyOrder(remaining, result);
                next = states.get(remaining[index] ?? remaining.at(-1));
                selectQuestion(next?.card ?? null);
                if (!remaining.length) {
                    const empty = element('div', 'builder-card empty-state');
                    empty.id = 'empty-questions';
                    empty.append(element('h2', '', 'Comienza tu cuestionario'),
                        element('p', '', 'Aquí aparecerán las preguntas de tu actividad educativa.'));
                    container.append(empty);
                }
                setStructureMessage('Pregunta eliminada.');
            },
        });
        if (ok) focusQuestion(next);
    }

    async function saveOrder(ids, moved) {
        const current = orderIds();
        if (ids.every((id, index) => id === current[index])) return;
        const ok = await structure.run({
            prepare() {
                setStructureMessage('Guardando el orden…');
                return true;
            },
            send: () => requestJson(builder.dataset.reorderUrl, 'PUT', {
                ids: ids.map(Number),
                structure_revision: structureRevision,
            }),
            confirm(result) {
                applyOrder(ids, result ?? {});
                setStructureMessage('Orden guardado.');
            },
        });
        if (ok) focusQuestion(moved, true);
    }

    function moveBy(state, offset) {
        if (!state) return;
        const ids = orderIds();
        const target = ids[ids.indexOf(state.id) + offset];
        if (target) saveOrder(moveQuestion(ids, state.id, target, offset > 0), state);
    }

    container.querySelectorAll('.question-card')
        .forEach(card => initializeCard(card));

    container.addEventListener('click', event => {
        const card = event.target.closest('.question-card');

        if (card) selectQuestion(card);
    });

    container.addEventListener('focusin', event => {
        const card = event.target.closest('.question-card');

        if (card) selectQuestion(card);
    });

    function clearDropTarget() {
        container.querySelector('[data-drop-position]')?.removeAttribute('data-drop-position');
    }

    container.addEventListener('dragstart', event => {
        const handle = event.target.closest('.drag-handle');
        if (!handle?.draggable || !event.dataTransfer) return;
        const card = handle.closest('.question-card');
        draggedId = card.dataset.questionId;
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', draggedId);
        selectQuestion(card);
    });

    container.addEventListener('dragover', event => {
        if (!draggedId || structure.busy || structure.requiresReview || structureBlocked()) return;
        clearDropTarget();
        const target = event.target.closest('.question-card');
        if (!target || target.dataset.questionId === draggedId) return;
        event.preventDefault();
        event.dataTransfer.dropEffect = 'move';
        const rect = target.getBoundingClientRect();
        target.dataset.dropPosition = event.clientY > rect.top + rect.height / 2 ? 'after' : 'before';
    });

    container.addEventListener('drop', event => {
        const moved = states.get(draggedId);
        const target = event.target.closest('.question-card');
        const position = target?.dataset.dropPosition;
        clearDropTarget();
        draggedId = null;
        if (!moved || !position) return;
        event.preventDefault();
        saveOrder(moveQuestion(orderIds(), moved.id, target.dataset.questionId, position === 'after'), moved);
    });

    container.addEventListener('dragend', () => {
        draggedId = null;
        clearDropTarget();
    });

    window.addEventListener('beforeunload', event => {
        const hasPendingChanges = [...states.values()]
            .some(state => state.dirty || state.saving || state.mediaBusy);

        if (hasPendingChanges || structure.busy || publication?.busy || metadataEditor?.state.dirty || metadataEditor?.state.saving) {
            event.preventDefault();
            event.returnValue = '';
        }
    });

    addButton.addEventListener('click', createQuestion);

    toolbarAddButton.addEventListener(
        'click',
        createQuestion
    );

    toolbarImageButton.addEventListener('click', () => {
        if (selectedState && !imageBlocked(selectedState)) selectedState.questionImage.open();
    });
    toolbarDuplicate.addEventListener('click', () => {
        if (selectedState) duplicateQuestion(selectedState);
    });
    toolbarUp.addEventListener('click', () => moveBy(selectedState, -1));
    toolbarDown.addEventListener('click', () => moveBy(selectedState, 1));

    const firstQuestion = container.querySelector('.question-card');

    if (firstQuestion) {
        selectQuestion(firstQuestion);
    }

    updateCounter();

    metadataEditor = initializeMetadataEditor(builder, {
        save: payload => requestJson(builder.dataset.metadataUrl, 'PUT', payload),
        refresh: refreshSaveStatus,
        onLocked: lockContent,
    });
    publication = initializePublication(builder, {
        manifest: () => ({
            metadata: metadataEditor.revision,
            structure: structureRevision,
            questions: orderIds().map(id => ({ id: Number(id), revision: states.get(id).revision })),
        }),
        blocked: () => Boolean(structure.busy || structure.requiresReview || metadataEditor.state.dirty ||
            metadataEditor.state.saving || [...states.values()].some(state =>
                state.dirty || state.saving || state.mediaBusy || state.mediaUnconfirmed || state.conflict)),
        async send(url, payload) {
            try {
                return await requestJson(url, 'POST', payload);
            } catch (error) {
                if (error.fields?.includes('questionnaire')) lockContent();
                throw error;
            }
        },
        changed() {
            const busy = Boolean(publication?.busy);
            for (const field of builder.querySelectorAll('[data-metadata-field]')) {
                const locked = busy || metadataEditor.state.locked || metadataEditor.state.conflict;
                if (field.type === 'checkbox' || field.tagName === 'SELECT') field.disabled = locked;
                else field.readOnly = locked;
            }
            states.forEach(state => setStructuralLock(state, state.saving, false));
            refreshStructureControls();
            refreshSaveStatus();
        },
    });
    refreshStructureControls();
    refreshSaveStatus();
});
