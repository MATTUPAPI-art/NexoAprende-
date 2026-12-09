const pictures = {
    flor: '🌼', hoja: '🍃', luna: '🌙', estrella: '⭐', árbol: '🌳', nube: '☁️',
    montaña: '⛰️', mariposa: '🦋', sol: '☀️', hongo: '🍄', bellota: '🌰', gota: '💧', vacío: '',
};
const alphabet = [...'ABCDEFGHIJKLMNÑOPQRSTUVWXYZÁÉÍÓÚÜ'];

export function lineBetween(size, start, end) {
    const row = Math.floor(end / size) - Math.floor(start / size);
    const col = end % size - start % size;
    if (row && col && Math.abs(row) !== Math.abs(col)) return [];
    const jump = Math.sign(row) * size + Math.sign(col);
    return Array.from({ length: Math.max(Math.abs(row), Math.abs(col)) + 1 }, (_, i) => start + i * jump);
}

export function scenePoint(clientX, clientY, bounds, width, height) {
    const scale = Math.min(bounds.width / width, bounds.height / height);
    if (scale <= 0) return null;
    const drawnWidth = width * scale;
    const drawnHeight = height * scale;
    const x = (clientX - bounds.left - (bounds.width - drawnWidth) / 2) / drawnWidth;
    const y = (clientY - bounds.top - (bounds.height - drawnHeight) / 2) / drawnHeight;

    return x >= 0 && x <= 1 && y >= 0 && y <= 1 ? { x, y } : null;
}

export function bindSceneTap(image, select) {
    let press = null;
    const moved = event => Math.hypot(event.clientX - press.x, event.clientY - press.y) > 10;
    const cancel = event => {
        if (press?.id === event.pointerId) press = null;
    };
    image.addEventListener('pointerdown', event => {
        if (!event.isPrimary || event.button !== 0) return;
        press = { id: event.pointerId, x: event.clientX, y: event.clientY };
        image.setPointerCapture(event.pointerId);
    });
    image.addEventListener('pointermove', event => {
        if (press?.id === event.pointerId && moved(event)) press = null;
    });
    image.addEventListener('pointercancel', cancel);
    image.addEventListener('lostpointercapture', cancel);
    image.addEventListener('pointerup', event => {
        if (press?.id !== event.pointerId) return;
        const isTap = !moved(event);
        press = null;
        if (isTap) select(event.clientX, event.clientY);
    });
}

function element(tag, text, classes) {
    const node = document.createElement(tag);
    if (text !== undefined) node.textContent = text;
    if (classes) node.className = classes;
    return node;
}

function setup(root) {
    const board = root.querySelector('[data-game-board]');
    const status = root.querySelector('[data-game-status]');
    const pause = root.querySelector('[data-game-pause]');
    const snapshot = root.querySelector('[data-round-state]');
    let round = JSON.parse(snapshot.textContent);
    snapshot.remove();
    let busy = false;
    let flashing;
    let focusCell = 0;
    let comparisonOpen = Boolean(round.comparison);

    async function move(action, payload = {}) {
        if (busy || board.hidden) return;
        busy = true;
        board.setAttribute('aria-busy', 'true');
        const active = document.activeElement?.dataset.gameKey;
        try {
            const response = await fetch(root.dataset.endpoint, {
                method: 'POST',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': root.dataset.csrf },
                body: JSON.stringify({ step: round.step, turn: round.turn, action, ...payload }),
            });
            if (!response.ok) {
                status.textContent = response.status === 409
                    ? 'La partida cambió o está abierta en otra pestaña. Actualiza la página para continuar.'
                    : response.status === 429
                        ? 'Haz una pausa breve antes de seguir. Tu progreso está guardado.'
                        : 'No se pudo guardar la acción. Si persiste, vuelve al mapa y abre la partida guardada.';
                return;
            }
            const result = await response.json();
            if (result.redirect) {
                window.location.assign(result.redirect);
                return;
            }
            const changedRound = round.step !== result.round.step;
            round = result.round;
            status.textContent = round.notice ?? '';
            if (changedRound) {
                focusCell = 0;
                comparisonOpen = Boolean(round.comparison);
            }
            const focus = action === 'inspect' ? 'comparison-heading' : action === 'identify' && !round.done ? 'candidate-' + payload.cell : active;
            render(changedRound ? 'heading' : focus);
            clearTimeout(flashing);
            if (round.flash?.length) {
                flashing = setTimeout(() => {
                    for (const index of round.flash) {
                        const card = board.querySelector('[data-game-key="memory-' + index + '"]');
                        if (card) updateMemoryFace(card, index, null);
                        round.faces[index] = null;
                    }
                    round.flash = [];
                }, 1000);
            }
        } catch {
            status.textContent = 'Se interrumpió la conexión. Puedes actualizar la página para recuperar el último paso guardado.';
        } finally {
            busy = false;
            board.removeAttribute('aria-busy');
        }
    }

    function button(label, key, activate, classes = null) {
        const control = element('button', label, classes);
        control.type = 'button';
        control.dataset.gameKey = key;
        if (activate) control.addEventListener('click', activate);
        return control;
    }

    function icon(name) {
        const graphic = element('span', pictures[name] ?? name);
        if (name in pictures) {
            graphic.setAttribute('role', 'img');
            graphic.setAttribute('aria-label', name);
        }
        return graphic;
    }

    function field(columns, classes = '') {
        const grid = element('div', undefined, 'gi-field ' + classes);
        grid.style.setProperty('--gi-cols', columns);
        return grid;
    }

    function updateMemoryFace(control, index, face) {
        control.replaceChildren(face ? icon(face) : element('span', '?'));
        control.setAttribute('aria-label', 'Carta ' + (index + 1) + (face ? ', ' + face : ', boca abajo'));
        control.dataset.pending = String(round.picked === index);
    }

    function memory() {
        const grid = field(round.faces.length > 8 ? 4 : Math.min(4, round.faces.length), 'gi-field--memory');
        round.faces.forEach((face, index) => {
            const control = button('', 'memory-' + index, () => {
                if (!round.flash?.length) move('pick', { cell: index });
            });
            updateMemoryFace(control, index, face);
            control.dataset.mark = String(round.matched.includes(index));
            control.disabled = round.done || round.matched.includes(index);
            grid.append(control);
        });
        return grid;
    }

    function search() {
        const area = element('div');
        const instructions = element('p', 'Arrastra de la primera a la última letra. También puedes pulsar ambos extremos. Con teclado, usa flechas y pulsa Intro en cada extremo.');
        const words = element('ul');
        for (const word of round.words) {
            const match = round.foundWords[word];
            words.append(element('li', match ? 'Encontrada: ' + word + '. ' + match.fact : word));
        }
        const grid = field(round.size, 'gi-field--search');
        grid.setAttribute('role', 'group');
        grid.setAttribute('aria-label', 'Letras del tablero');
        const found = new Set(Object.values(round.foundWords).flatMap(match => match.path));
        let anchor = null;
        let pointer = null;
        function highlight(end) {
            const path = new Set(anchor === null ? [] : lineBetween(round.size, anchor, end ?? anchor));
            for (const control of grid.children) {
                control.dataset.pending = String(path.has(Number(control.dataset.cell)));
            }
        }
        function submit(start, end) {
            anchor = null;
            highlight(null);
            move('connect', { start, end });
        }
        function select(index) {
            if (anchor === null) {
                anchor = index;
                highlight(index);
                status.textContent = 'Inicio seleccionado. Elige la última letra.';
            } else if (anchor === index) {
                anchor = null;
                highlight(null);
            } else {
                submit(anchor, index);
            }
        }
        function cellAt(event) {
            const cell = document.elementFromPoint(event.clientX, event.clientY)?.closest('[data-cell]');
            return cell && grid.contains(cell) ? Number(cell.dataset.cell) : null;
        }
        round.grid.forEach((letter, index) => {
            const control = button(letter, 'letter-' + index);
            control.dataset.cell = index;
            control.dataset.mark = String(found.has(index));
            control.tabIndex = index === focusCell ? 0 : -1;
            control.setAttribute('aria-label', letter + ', fila ' + (Math.floor(index / round.size) + 1) + ', columna ' + (index % round.size + 1)
                + (found.has(index) ? ', encontrada' : ''));
            control.disabled = round.done;
            control.addEventListener('focus', () => {
                if (grid.children[focusCell]) grid.children[focusCell].tabIndex = -1;
                focusCell = index;
                control.tabIndex = 0;
            });
            control.addEventListener('click', event => { if (!event.detail) select(index); });
            grid.append(control);
        });
        grid.addEventListener('keydown', event => {
            const index = Number(event.target.dataset.cell);
            const deltas = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -round.size, ArrowDown: round.size };
            if (event.key === 'Escape') {
                anchor = null;
                highlight(null);
            } else if ((event.key === 'Enter' || event.key === ' ') && Number.isInteger(index) && !round.done) {
                event.preventDefault();
                select(index);
            } else if (event.key in deltas && Number.isInteger(index)) {
                event.preventDefault();
                grid.children[index + deltas[event.key]]?.focus();
                if (anchor !== null) highlight(focusCell);
            }
        });
        grid.addEventListener('pointerdown', event => {
            const start = cellAt(event);
            if (start === null || event.button !== 0 || !event.isPrimary || round.done) return;
            pointer = { id: event.pointerId, start, prior: anchor, end: start };
            anchor = start;
            grid.children[start].focus({ preventScroll: true });
            grid.setPointerCapture(event.pointerId);
            highlight(start);
        });
        grid.addEventListener('pointermove', event => {
            if (pointer?.id !== event.pointerId) return;
            const end = cellAt(event);
            if (end !== null) {
                pointer.end = end;
                highlight(end);
            }
        });
        grid.addEventListener('pointerup', event => {
            if (pointer?.id !== event.pointerId) return;
            const { start, end, prior } = pointer;
            pointer = null;
            if (start !== end) {
                submit(start, end);
            } else {
                anchor = prior;
                select(start);
            }
        });
        grid.addEventListener('pointercancel', () => {
            anchor = pointer?.prior ?? null;
            pointer = null;
            highlight(null);
        });
        area.append(instructions, words, grid);
        return area;
    }

    function targets() {
        const area = element('div');
        if (round.symbols) {
            const clue = element('p', 'Busca: ');
            clue.append(...round.symbols.map(icon));
            area.append(clue);
        }
        area.append(element('p', round.matched.length + ' de ' + round.targetCount + ' encontrados'));
        (round.scenes ?? [round.field]).forEach((items, scene) => {
            const group = element('section', undefined, round.scenes ? 'gi-scene' : '');
            if (round.scenes) group.append(element('h3', 'Escena ' + (scene + 1)));
            const grid = field(items.length > 8 ? 5 : 4);
            items.forEach((name, index) => {
                const control = button('', 'target-' + scene + '-' + index, () => move('pick', { cell: index }));
                control.append(icon(name));
                control.dataset.mark = String(round.matched.includes(index));
                control.dataset.empty = String(name === 'vacío');
                control.disabled = round.done || round.matched.includes(index);
                control.setAttribute('aria-label', name + ' en posición ' + (index + 1));
                grid.append(control);
            });
            group.append(grid);
            area.append(group);
        });
        return area;
    }

    function illustratedDifferences() {
        const area = element('div');
        const progress = element('p', round.foundCount + ' de ' + round.targetCount + ' diferencias encontradas');
        progress.dataset.differencesProgress = '';
        area.append(progress);
        const gallery = element('div', undefined, 'gi-differences-gallery');
        for (const [scene, url] of Object.entries(round.images)) {
            const side = scene.toUpperCase();
            const figure = element('figure');
            const canvas = element('div', undefined, 'gi-differences-canvas');
            const image = element('img');
            image.src = url;
            image.alt = 'Vista ' + side + ' de ' + round.prompt;
            image.width = round.width;
            image.height = round.height;
            image.draggable = false;
            image.dataset.differencesScene = scene;
            if (!round.done) {
                bindSceneTap(image, (x, y) => {
                    const point = scenePoint(x, y, image.getBoundingClientRect(), round.width, round.height);
                    if (point) move('locate', { scene, ...point });
                });
            }
            const ns = 'http://www.w3.org/2000/svg';
            const overlay = document.createElementNS(ns, 'svg');
            overlay.setAttribute('aria-hidden', 'true');
            overlay.setAttribute('viewBox', '0 0 ' + round.width + ' ' + round.height);
            for (const mark of round.markers.filter(marker => marker.scenes.includes(scene))) {
                const circle = document.createElementNS(ns, 'circle');
                circle.setAttribute('cx', mark.x * round.width);
                circle.setAttribute('cy', mark.y * round.height);
                circle.setAttribute('r', '22');
                circle.dataset.differencesMarker = '';
                overlay.append(circle);
            }
            canvas.append(image, overlay);
            figure.append(canvas, element('figcaption', 'Escena ' + side));
            gallery.append(figure);
        }
        area.append(gallery);
        if (!round.done) {
            area.append(element('p', 'Pulsa en la ilustración o abre la comparación por texto para jugar sin distinguir los colores.'));
        }
        const text = element('details', undefined, 'gi-differences-comparison');
        text.open = comparisonOpen;
        text.addEventListener('toggle', () => { if (text.isConnected) comparisonOpen = text.open; });
        text.append(element('summary', 'Comparar por texto'));
        if (!round.done) {
            text.append(element('p', 'Abre un objeto y compara sus dos descripciones. Marca solo los que cambiaron.'));
        }
        const items = element('ul', undefined, 'gi-tiles');
        round.candidates.forEach((candidate, index) => {
            const item = element('li');
            if (candidate.found || round.done) {
                item.textContent = candidate.found ? candidate.name + ' · Encontrado' : candidate.name;
            } else {
                item.append(button(candidate.name, 'candidate-' + index, () => {
                    comparisonOpen = true;
                    move('inspect', { cell: index });
                }));
            }
            items.append(item);
        });
        text.append(items);
        if (round.comparison && !round.done) {
            const comparison = round.comparison;
            const heading = element('h3', round.candidates[comparison.index].name);
            heading.tabIndex = -1;
            heading.dataset.gameKey = 'comparison-heading';
            heading.setAttribute('aria-describedby', 'gi-comparison-a gi-comparison-b');
            const sceneA = element('p', 'Escena A: ' + comparison.a);
            const sceneB = element('p', 'Escena B: ' + comparison.b);
            sceneA.id = 'gi-comparison-a';
            sceneB.id = 'gi-comparison-b';
            text.append(heading, sceneA, sceneB,
                button('Marcar como diferencia', 'compare-confirm', () => move('identify', { cell: comparison.index }), 'gp-btn gp-btn-primary'));
        }
        area.append(text);
        return area;
    }

    function guess() {
        const area = element('div');
        area.append(element('p', round.masked.join(' '), 'gi-word'), element('p', 'Pasos de exploración disponibles: ' + round.remaining));
        const keyboard = element('div', undefined, 'gi-keys');
        keyboard.setAttribute('role', 'group');
        keyboard.setAttribute('aria-label', 'Teclado de letras');
        for (const letter of alphabet) {
            const key = button(letter, 'key-' + letter, () => move('letter', { letter }));
            key.disabled = round.done || round.used.includes(letter);
            keyboard.append(key);
        }
        area.append(keyboard);
        return area;
    }

    function sequence() {
        const area = element('div');
        if (round.pattern.length) {
            const pattern = element('p');
            pattern.append(...round.pattern.map(icon));
            area.append(pattern);
        }
        if (round.observing && !round.done) {
            area.append(button('Estoy listo', 'observe', () => move('observe'), 'gp-btn gp-btn-primary'));
            return area;
        }
        const path = element('ol');
        for (const index of round.chosen) {
            const item = element('li');
            item.append(icon(round.tiles[index]));
            path.append(item);
        }
        area.append(element('p', round.chosen.length + ' de ' + round.length + ' piezas colocadas'), path);
        const tray = element('div', undefined, 'gi-tiles');
        round.tiles.forEach((name, index) => {
            const key = button('', 'tile-' + index, () => move('pick', { cell: index }));
            key.append(icon(name));
            key.disabled = round.done || round.chosen.length === round.length || (round.consume && round.chosen.includes(index));
            tray.append(key);
        });
        area.append(tray);
        if (!round.done) {
            const undo = button('Retirar última pieza', 'undo', () => move('undo'), 'gp-btn gp-btn-secondary');
            const check = button('Comprobar orden', 'check', () => move('check'), 'gp-btn gp-btn-primary');
            undo.disabled = !round.chosen.length;
            check.disabled = round.chosen.length !== round.length;
            area.append(undo, ' ', check);
        }
        return area;
    }

    function written() {
        const form = element('form');
        if (round.observing && !round.done) {
            form.append(button('Estoy listo', 'observe', () => move('observe'), 'gp-btn gp-btn-primary'));
            return form;
        }
        const label = element('label', 'Escribe una respuesta breve');
        label.htmlFor = 'gi-written';
        const input = element('input', undefined, 'gi-input');
        input.id = 'gi-written';
        input.maxLength = 180;
        input.required = true;
        input.dataset.gameKey = 'written';
        const send = button('Comprobar respuesta', 'write', null, 'gp-btn gp-btn-primary');
        send.type = 'submit';
        form.addEventListener('submit', event => {
            event.preventDefault();
            move('write', { text: input.value });
        });
        if (!round.done) {
            if (round.reference.length) {
                const reference = element('ul');
                reference.append(...round.reference.map(item => element('li', item)));
                form.append(reference);
            }
            form.append(label, ' ', input, ' ', send);
        }
        return form;
    }

    function render(focus) {
        const heading = element('h2', round.prompt);
        heading.tabIndex = -1;
        heading.dataset.gameKey = 'heading';
        board.replaceChildren(heading);
        if (round.passage) board.append(element('blockquote', round.passage));
        board.append(({ memory, search, differences: targets, 'illustrated-differences': illustratedDifferences,
            hunt: targets, guess, sequence, text: written })[round.type]());
        if (round.hint) board.append(element('p', 'Pista: ' + round.hint));
        if (round.done) {
            board.append(element('p', round.success ? 'Desafío resuelto.' : 'Desafío cerrado.'));
            if (round.review) board.append(element('p', round.review));
            if (round.example) board.append(element('p', 'Ejemplo de respuesta: ' + round.example));
        }
        const controls = element('div', undefined, 'gi-controls');
        if (round.done) {
            controls.append(button('Continuar', 'next', () => move('next'), 'gp-btn gp-btn-primary'));
        } else {
            if (!round.hint) controls.append(button('Ver pista', 'hint', () => move('hint'), 'gp-btn gp-btn-secondary'));
            controls.append(button('Cerrar este desafío', 'skip', () => move('skip'), 'gp-btn gp-btn-secondary'));
        }
        board.append(controls);
        const progress = document.querySelector('[data-game-progress]');
        if (progress) progress.textContent = 'Desafío ' + (round.step + 1) + ' de ' + round.total;
        const fill = document.querySelector('.gp-progress-fill');
        if (fill) fill.style.width = (100 * round.step / round.total) + '%';
        if (focus) {
            const target = [...board.querySelectorAll('[data-game-key]')].find(node => node.dataset.gameKey === focus && !node.disabled);
            (target ?? board.querySelector('[data-game-key="next"], button:not(:disabled)') ?? heading).focus({ preventScroll: true });
        }
    }

    pause.addEventListener('click', () => {
        board.hidden = !board.hidden;
        root.querySelector('[data-game-paused]').hidden = !board.hidden;
        pause.textContent = board.hidden ? 'Retomar' : 'Pausar';
        pause.setAttribute('aria-expanded', String(!board.hidden));
        if (board.hidden) {
            const watch = document.querySelector('[data-game-stopwatch]');
            if (watch) watch.open = false;
        }
    });
    root.addEventListener('keydown', event => {
        if (round.type !== 'guess' || round.done || board.hidden || event.repeat || event.altKey || event.ctrlKey || event.metaKey) return;
        const letter = event.key.toUpperCase();
        if (alphabet.includes(letter) && !round.used.includes(letter)) {
            event.preventDefault();
            move('letter', { letter });
        }
    });
    render();
}

if (typeof document !== 'undefined') {
    document.querySelectorAll('[data-interactive-game]').forEach(setup);
}
