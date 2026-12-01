import { sendImageRequest } from './questionnaire-image-editor.js';
import { initializeBuilderTabs, initializeMetadataEditor } from './questionnaire-metadata-editor.js';

document.addEventListener('DOMContentLoaded', () => {
    const builder = document.querySelector('#questionnaire-builder');

    if (!builder) return;
    initializeBuilderTabs(builder);
    if (builder.dataset.contentLocked === 'true') return;

    const container = document.querySelector('#questions-container');
    const addButton = document.querySelector('#add-question-button');
    const toolbarAddButton = document.querySelector('#toolbar-add-question');
    const toolbarImageButton = document.querySelector('#toolbar-question-image');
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

    let isCreating = false;
    let creationUnconfirmed = false;
    let creationError = '';
    let csrfNeedsRefresh = false;
    let contentLocked = false;
    let metadataEditor = null;
    let selectedState = null;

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
        const items = [...states.values()];

        if (items.some(state => state.mediaBusy)) {
            setStatus('Guardando imagen…', 'saving');
            return;
        }

        if (isCreating || metadataEditor?.state.saving || items.some(state => state.saving)) {
            setStatus('Guardando cambios...', 'saving');
            return;
        }

        if (contentLocked) {
            setStatus('Contenido bloqueado por asignaciones', 'error');
            return;
        }

        if (creationUnconfirmed) {
            setStatus(
                'No se confirmó la creación. Verifica recargando.',
                'error'
            );
            return;
        }

        if (creationError) {
            setStatus(creationError, 'error');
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
        selectedState = states.get(card.dataset.questionId) ?? null;
        refreshImageToolbar();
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
        return contentLocked || state.conflict || state.saving ||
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
        });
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

    function setStructuralLock(state, locked) {
        const readOnly = state.conflict || contentLocked || state.mediaBusy || state.mediaUnconfirmed;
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
        refreshImageToolbar();
    }

    async function persistQuestion(state) {
        if (state.saving || !state.dirty || state.conflict || contentLocked || state.mediaUnconfirmed) return;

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

    function initializeCard(card) {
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
        state.questionImage = imageControl(state, state, 'Pregunta');
        initialQuestionImage?.remove();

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
            <div class="drag-handle" aria-hidden="true">
                ⠿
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
                    type="button"
                    disabled
                >
                    Duplicar
                </button>

                <button
                    class="icon-button"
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

    async function createQuestion() {
        if (isCreating || creationUnconfirmed || contentLocked) return;

        isCreating = true;
        creationError = '';

        addButton.disabled = true;
        toolbarAddButton.disabled = true;

        refreshSaveStatus();

        try {
            const { question, revision } = await request(
                storeUrl,
                'POST',
                {
                    question_text: 'Pregunta sin título',
                    question_type: 'written',
                    is_required: false,
                    options: [],
                }
            );

            document.querySelector('#empty-questions')
                ?.remove();

            const card = renderQuestion(question, revision);

            container.append(card);

            initializeCard(card);

            selectQuestion(card);

            updateCounter();

            card.scrollIntoView({
                behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
                block: 'center',
            });

            card.querySelector('.question-text').focus({
                preventScroll: true,
            });

        } catch (error) {
            creationUnconfirmed = Boolean(error.uncertain);
            creationError = error.message;
            if (error.fields?.includes('questionnaire')) {
                lockContent();
            }

        } finally {
            isCreating = false;

            addButton.disabled = creationUnconfirmed || contentLocked;
            toolbarAddButton.disabled = creationUnconfirmed || contentLocked;

            refreshSaveStatus();
        }
    }

    container.querySelectorAll('.question-card')
        .forEach(initializeCard);

    container.addEventListener('click', event => {
        const card = event.target.closest('.question-card');

        if (card) selectQuestion(card);
    });

    container.addEventListener('focusin', event => {
        const card = event.target.closest('.question-card');

        if (card) selectQuestion(card);
    });

    window.addEventListener('beforeunload', event => {
        const hasPendingChanges = [...states.values()]
            .some(state => state.dirty || state.saving || state.mediaBusy);

        if (hasPendingChanges || isCreating || metadataEditor?.state.dirty || metadataEditor?.state.saving) {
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
    addButton.disabled = false;
    toolbarAddButton.disabled = false;
    refreshSaveStatus();
});
