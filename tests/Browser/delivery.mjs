export async function checkDelivery({ cdp, evaluate, until, loginTutor, startProfile, leaveProfile, reloadPage,
    capture, setMotion, url, width, theme, ollama }) {
    const ready = () => evaluate('document.readyState === "complete"');
    const onPage = (path) => cdp('Page.navigate', { url: url + path });
    const click = (selector) => evaluate(`document.querySelector(${JSON.stringify(selector)}).click()`);
    const matchTheme = () => evaluate(`document.documentElement.dataset.colorMode === ${JSON.stringify(theme)}`);
    const balance = 'Number(document.querySelector("#recompensas .sr-stat-value")?.textContent)';
    const panel = 'document.querySelector(".foxy-panel").getBoundingClientRect()';

    await cdp('Emulation.setPageScaleFactor', { pageScaleFactor: 1 });
    await setMotion('reduce');
    await onPage('/');
    await until(() => evaluate('document.querySelector("[data-pg-static]:checked")?.disabled'), 'El universo no activó el modo accesible.');
    await evaluate(`(() => {
        const picker = document.querySelector('#lumina-color-mode');
        picker.value = ${JSON.stringify(theme)};
        picker.dispatchEvent(new Event('change'));
        document.querySelector('[data-playground]').scrollIntoView({ block: 'center', behavior: 'instant' });
        window.qaAwards = [];
        document.addEventListener('lumina:playground-score', ({detail}) => qaAwards.push(detail));
    })()`);
    await until(matchTheme, 'No se aplicó el tema solicitado.');
    await click('[data-pg-launch]');
    await until(() => evaluate('qaAwards.some(({value,delta}) => value === 1 && delta === 1)'), 'No se registró el punto del primer rebote.');
    await until(() => evaluate('!document.querySelector("[data-pg-catch]").disabled'), 'Flojera no apareció.');
    await evaluate(`document.querySelector('[data-pg-catch]').click(); document.querySelector('[data-pg-catch]').click()`);
    const scores = await evaluate(`({
        catchCount: qaAwards.filter(({kind,value,delta}) => kind === 'catch' && value === 5 && delta === 5).length,
        score: +document.querySelector('[data-pg-score]').value,
        deltas: qaAwards.reduce((total, award) => total + award.delta, 0),
        record: +localStorage.getItem('lumina.playground.record')
    })`);
    if (scores.catchCount !== 1 || scores.score !== scores.deltas || scores.record !== scores.score) {
        throw new Error('Puntuación recreativa incoherente: ' + JSON.stringify(scores));
    }
    await capture('universo', '[data-playground]');
    await reloadPage();
    await until(() => evaluate(`+document.querySelector('[data-pg-record]').value === ${scores.record}`), 'El récord no persistió.');
    await until(matchTheme, 'El tema no persistió tras recargar.');
    if (width === 1440 && theme === 'light') {
        await setMotion('no-preference');
        await until(() => evaluate('!document.querySelector("#lumina-playground").hidden'), 'No se abrió el universo animado.');
        const start = await evaluate(`(async () => {
            const canvas = document.querySelector('#lumina-playground');
            canvas.scrollIntoView({ block: 'center', behavior: 'instant' });
            document.querySelector('[data-pg-reset]').click();
            await new Promise(resolve => requestAnimationFrame(resolve));
            const box = canvas.getBoundingClientRect();
            return { x: box.left + box.width * .75, y: box.top + box.height / 2 };
        })()`);
        await cdp('Input.dispatchMouseEvent', { type: 'mousePressed', ...start, button: 'left', buttons: 1, clickCount: 1 });
        const end = { x: start.x + 120, y: start.y };
        await cdp('Input.dispatchMouseEvent', { type: 'mouseMoved', ...end, buttons: 1 });
        await evaluate('new Promise(resolve => requestAnimationFrame(() => resolve(true)))');
        await cdp('Input.dispatchMouseEvent', { type: 'mouseReleased', ...end, button: 'left', clickCount: 1 });
        await until(() => evaluate('+document.querySelector("[data-pg-score]").value >= 1'), 'El lanzamiento animado no registró el rebote.');
        await capture('universo-animado', '#lumina-playground');
        await setMotion('reduce');
    }

    await loginTutor();
    await until(ready, 'El panel familiar no terminó de cargar.');
    await click('[data-foxy-widget] summary');

    if (width === 360) await dragFoxy(cdp, evaluate, -42, 20);
    const before = await evaluate(panel + '.toJSON()');
    await dragFoxy(cdp, evaluate, 38, -48);
    const after = await evaluate(panel + '.toJSON()');
    console.log('Foxy ' + width + ' px antes -> después: ' + [before.width, before.height, after.width, after.height].join(', '));
    if (after.width < before.width + 10 || after.height < before.height + 10 || after.right > width || after.top < 0
        || Math.abs(after.bottom - before.bottom) > 2 || Math.abs(after.left - before.left) > 2) {
        throw new Error('Foxy no amplió su área hacia arriba y a la derecha.');
    }
    await evaluate(`(() => {
        const field = document.querySelector('[data-fw-input]');
        field.value = 'Propón dos pasos para practicar la fluidez lectora con un texto breve.';
        field.form.requestSubmit();
    })()`);
    const answerStatus = ollama ? 'generated' : 'offline';
    await until(() => evaluate(`!!document.querySelector('[data-msg-status="${answerStatus}"]') && !document.querySelector('[data-foxy-transport][aria-busy]')`),
        'No llegó la respuesta esperada de Foxy (' + answerStatus + ').', 285);
    await capture('foxy');
    await click('.foxy-close-btn');

    for (const [id, stage, name] of [[1, 'preadolescente', 'Aventureros'], [2, 'infantil', 'Exploradores'], [3, 'adolescente', 'Desafíos']]) {
        await startProfile(id, stage);
        await until(matchTheme, 'El perfil no conservó el tema.');
        const size = await evaluate(`({
            viewport: innerWidth, scale: visualViewport.scale, content: document.documentElement.scrollWidth,
            overflow: [...document.querySelectorAll('body *')].filter(el => el.getBoundingClientRect().right > ${width} + 1)
                .slice(0, 8).map(el => el.id || el.className)
        })`);
        if (size.viewport !== width || size.scale !== 1 || size.content > width + 1) {
            throw new Error('El perfil desborda el ancho al 100 %: ' + JSON.stringify(size));
        }
        if (theme === 'dark') {
            const contrast = await evaluate(`(() => {
                const section = document.querySelector('.sp-games-grid').closest('.sp-section');
                const link = section.querySelector('a.sp-see-all');
                const luminance = rgb => rgb.match(/\\d+/g).slice(0, 3).map(Number)
                    .map(value => value / 255).map(c => c <= .04045 ? c / 12.92 : ((c + .055) / 1.055) ** 2.4)
                    .reduce((sum, c, i) => sum + c * [.2126, .7152, .0722][i], 0);
                const colors = [getComputedStyle(link).color, getComputedStyle(section).backgroundColor].map(luminance);
                return (Math.max(...colors) + .05) / (Math.min(...colors) + .05);
            })()`);
            if (!(contrast >= 4.5)) throw new Error('Ver por niveles tiene contraste insuficiente: ' + contrast);
        }
        await until(() => evaluate(`(async () => {
            const tiles = [...document.querySelectorAll('.sp-game-card')];
            const layers = [...document.querySelectorAll('.sp-hero-layer')];
            if (tiles.length !== 6 || layers.length !== 3 || document.querySelector('.sp-stage-pill')?.textContent.trim() !== ${JSON.stringify(name)}) return false;
            const sources = [...tiles.map(tile => tile.querySelector('img')?.src),
                ...layers.map(layer => getComputedStyle(layer).backgroundImage.slice(5, -2))];
            await Promise.all(sources.map(async src => { const image = new Image(); image.src = src; await image.decode(); }));
            return new Set(tiles.map(tile => tile.hash)).size === 6;
        })()`), 'Fallaron las ilustraciones o los seis juegos de ' + stage);
        await capture('perfil-' + stage);
        await click('[data-open-modal="sp-profile-modal"]');
        await until(() => evaluate('!!document.querySelector("#sp-profile-modal[open]")'), 'No abrió Editar perfil.');
        await capture('edicion-' + stage);
        if (id === 1) {
            await evaluate(`(() => {
                const form = document.querySelector('#sp-profile-modal form');
                form.elements.student_display_name.value = 'Apodo ficticio QA';
                form.querySelector('input[name=student_avatar]:not(:checked)').checked = true;
                form.elements.student_display.value = 'large';
                form.requestSubmit();
            })()`);
            await until(() => evaluate(`document.querySelector('.sp-hero-name')?.textContent.includes('Apodo ficticio QA') && document.body.dataset.display === 'large'`),
                'El modal no guardó el apodo, avatar y presentación.');
            if (!await evaluate(`document.querySelector('input[name=student_avatar]:checked')?.value !== 'fox'`)) throw new Error('No persistió el avatar.');
            await until(() => evaluate('!!document.querySelector("#sp-profile-modal[open] [role=status]")'), 'El editor no mostró confirmación.');
        }
        await click('[data-close-modal="sp-profile-modal"]');
        await click('[data-open-modal="sp-rewards-modal"]');
        await until(() => evaluate('!!document.querySelector("#sp-rewards-modal[open] form")'), 'No abrió la tienda.');
        if (id === 1) {
            if (await evaluate(balance) !== 35) throw new Error('El universo alteró los puntos educativos.');
            await evaluate(`(() => {
                const reward = document.querySelector('input[value="foxy-outfit-astronaut"]');
                reward.checked = true;
                reward.form.requestSubmit();
            })()`);
            await until(() => evaluate(`${balance} === 20 && !!document.querySelector('[data-foxy-widget] img[data-foxy-outfit][src$="astronaut.png"]')`),
                'No se equipó el vestuario o no se descontaron exactamente 15 puntos.');
            await until(() => evaluate('!!document.querySelector("#sp-rewards-modal[open] [role=status]") && !document.querySelector("#sp-profile-modal[open]")'),
                'La tienda no mostró la confirmación del canje en su propio modal.');
            await capture('tienda');
            await reloadPage();
            await until(() => evaluate(`${balance} === 20 && !!document.querySelector('[data-foxy-widget] img[data-foxy-outfit][src$="astronaut.png"]')`),
                'El canje no persistió al recargar.');
            await click('.sp-game-card');
            await until(() => evaluate('location.pathname.endsWith("/juegos") && location.hash === "#attention-dogs"'), 'La portada no condujo al mapa del juego.');
            await onPage('/modo-supervisado');
            await until(() => evaluate('document.body.dataset.stage === "preadolescente"'), 'No se recuperó el panel supervisado.');
        } else {
            if (await evaluate(balance) !== 0 || await evaluate(`!!document.querySelector('[data-foxy-widget] [data-foxy-outfit], input[value="foxy-outfit-none"]')`)) {
                throw new Error('El perfil hermano recibió puntos o vestuario ajenos.');
            }
            await click('[data-close-modal="sp-rewards-modal"]');
        }
        if (id === 1) {
            const blocked = await evaluate(`fetch('/ayuda', { headers: { Accept: 'application/json' } }).then(response => response.status)`);
            if (blocked !== 403) throw new Error('La supervisión permitió acceder al chat adulto.');
            await click('[data-exit-modal]');
            await evaluate(`(() => {
                const field = document.querySelector('dialog[open] input[name=password]');
                field.value = 'contraseña-ficticia-incorrecta';
                field.form.requestSubmit();
            })()`);
            await until(() => evaluate(`!!document.querySelector('dialog[open] input[name=password]') && location.pathname !== '/panel' && !!document.querySelector('.sp-error')`),
                'El intento de salida con contraseña incorrecta no quedó protegido.');
            await click('[data-close-modal="sp-exit-dialog"]');
        }
        await leaveProfile();
    }
    console.log(`Entrega Chrome ${width}px al 100 %, tema ${theme}. Tres etapas, 6 juegos por etapa, modales, tienda, Foxy ${answerStatus}, universo y salida protegida.`);
}

export async function checkSupervisedFoxy({ cdp, evaluate, until, loginTutor, startProfile, leaveProfile, reloadPage, setMotion, width, studentDialogsAsset }) {
    const select = selector => `document.querySelector(${JSON.stringify(selector)})`;
    const click = selector => evaluate(select(selector) + '.click()');
    const field = select('[data-fw-input]');
    const chat = select('[data-fw-chat]');
    const form = select('[data-fw-form]');
    const closed = select('.foxy-widget:not([open]) .foxy-trigger-img');
    const open = select('.foxy-widget[open] .fw-avatar');
    const panel = select('.foxy-panel');
    const ready = () => evaluate('document.readyState === "complete"');
    const rewards = '[data-open-modal="sp-rewards-modal"]';
    const closeRewards = '[data-close-modal="sp-rewards-modal"]';

    async function clickAt(selector) {
        const point = await evaluate(`(async () => {
            const node = ${select(selector)};
            node.scrollIntoView({ block: 'center', behavior: 'instant' });
            await new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)));
            const rect = node.getBoundingClientRect();
            const x = rect.left + rect.width / 2, y = rect.top + rect.height / 2;
            const target = document.elementFromPoint(x, y);
            return { x, y, hit: node.contains(target), target: target?.id || target?.getAttribute('class') };
        })()`);
        if (!point?.hit) throw new Error('Chrome no pudo alcanzar ' + selector + ': ' + JSON.stringify(point));
        const { x, y } = point;
        await cdp('Input.dispatchMouseEvent', { type: 'mousePressed', x, y, button: 'left', buttons: 1, clickCount: 1 });
        await cdp('Input.dispatchMouseEvent', { type: 'mouseReleased', x, y, button: 'left', clickCount: 1 });
    }

    const outfit = (selector, file) => until(() => evaluate(`${selector}?.src.endsWith(${JSON.stringify(file)})`), 'No se mostró ' + file);
    async function finishResponse() {
        await until(() => evaluate('typeof qaFinishFoxy === "function"'), 'Laravel no respondió al chat.');
        await evaluate('qaFinishFoxy(); delete window.qaFinishFoxy');
    }
    await cdp('Emulation.setPageScaleFactor', { pageScaleFactor: 1 });
    await setMotion('reduce');
    await loginTutor();
    await evaluate("luminaTheme.set('day')");
    await startProfile(1, 'preadolescente');
    const leaked = await evaluate(`[...document.querySelectorAll('dialog:not([open])')].filter(dialog =>
        getComputedStyle(dialog).display !== 'none' && dialog.getClientRects().length).map(dialog => dialog.id)`);
    if (leaked.length) throw new Error('Diálogos cerrados que Chrome todavía muestra: ' + leaked.join(', '));
    if (!await evaluate(`innerWidth === ${width} && visualViewport.scale === 1`)) throw new Error('Ancho de prueba o zoom incorrecto.');
    const history = '[data-open-modal="sp-history-modal"]';
    const edit = '[data-open-modal="sp-profile-modal"]';
    const exit = '[data-exit-modal]';
    const dialogs = ['sp-rewards-modal', 'sp-history-modal', 'sp-profile-modal', 'sp-exit-dialog'];
    const counts = `[...document.querySelectorAll('dialog')].reduce((state, dialog) => {
        if (dialog.open) state.open.push(dialog.id);
        if (dialog.getClientRects().length && getComputedStyle(dialog).visibility !== 'hidden') state.visible.push(dialog.id);
        if (dialog.matches(':modal')) state.modal.push(dialog.id);
        return state;
    }, { open: [], visible: [], modal: [] })`;
    const assertDialogs = async expected => {
        const snapshot = await evaluate(counts);
        if (Object.values(snapshot).some(ids => ids.join() !== expected)) {
            throw new Error('Estado incorrecto del modal ' + (expected || 'cerrado') + ': ' + JSON.stringify(snapshot));
        }
    };
    await until(() => evaluate(`document.body.hasAttribute('data-dialogs-managed')
        && [...document.scripts].filter(script => script.src.endsWith(${JSON.stringify('/build/' + studentDialogsAsset)})).length === 1
        && ![...document.scripts].some(script => script.src.includes('/@vite/client'))`), 'Chrome no cargó un único gestor compilado de Vite.');
    await assertDialogs('');

    for (let round = 0; round < 2; round++) {
        await clickAt(rewards);
        await assertDialogs('sp-rewards-modal');
        await clickAt('label:has(input[value="bosque"])');
        await clickAt('#sp-rewards-modal button[type=submit]');
        await until(() => evaluate('!!document.querySelector("#sp-rewards-modal[open] [role=status]")'),
            'Personalización no confirmó la preferencia guardada.');
        await assertDialogs('sp-rewards-modal');
        await clickAt(closeRewards);
        await assertDialogs('');

        await clickAt(history);
        await clickAt('#sp-history-modal a[rel=next]');
        await until(() => evaluate('location.search.includes("page=2") && !!document.querySelector("#sp-history-modal[open]")'),
            'No se abrió la página siguiente del historial.');
        await assertDialogs('sp-history-modal');
        await clickAt('[data-close-modal="sp-history-modal"]');
        await assertDialogs('');

        await clickAt(edit);
        await assertDialogs('sp-profile-modal');
        await clickAt('[data-close-modal="sp-profile-modal"]');
        const oldTheme = await evaluate('luminaTheme.current()');
        await clickAt('#sp-theme-toggle');
        await until(() => evaluate(`luminaTheme.current() !== ${JSON.stringify(oldTheme)}`), 'El tema no cambió tras cerrar el editor.');
        await reloadPage();
        await until(() => evaluate('document.body.hasAttribute("data-dialogs-managed")'), 'No se inició el gestor después de recargar.');
        await assertDialogs('');

        const overlaps = await evaluate(`(() => {
            const openers = ${JSON.stringify(dialogs)};
            for (const id of openers) {
                document.querySelector('[data-open-modal="' + id + '"]').click();
                const state = ${counts};
                if (Object.values(state).some(ids => ids.join() !== id)) return state;
            }
            return null;
        })()`);
        if (overlaps) throw new Error('Alternar rápido dejó diálogos superpuestos: ' + JSON.stringify(overlaps));
        await clickAt('[data-close-modal="sp-exit-dialog"]');
        await assertDialogs('');
    }
    await clickAt(history);
    await clickAt('#sp-history-modal a[rel=prev]');
    await until(() => evaluate('!location.search.includes("page=2") && !!document.querySelector("#sp-history-modal[open]")'),
        'No se pudo volver a la primera página del historial.');
    await clickAt('[data-close-modal="sp-history-modal"]');
    await evaluate("luminaTheme.set('day')");
    await clickAt(rewards);
    await cdp('Input.dispatchMouseEvent', { type: 'mousePressed', x: 2, y: 2, button: 'left', buttons: 1, clickCount: 1 });
    await cdp('Input.dispatchMouseEvent', { type: 'mouseReleased', x: 2, y: 2, button: 'left', clickCount: 1 });
    await assertDialogs('');
    await evaluate('window.scrollTo({top:0,behavior:"instant"})');
    await cdp('Input.dispatchMouseEvent', { type: 'mouseWheel', x: width - 24, y: 120, deltaX: 0, deltaY: 420 });
    await until(() => evaluate('scrollY > 0 && !document.querySelector("[inert]")'), 'El panel siguió bloqueado al cerrar.');

    const onlyModal = id => evaluate(`[...document.querySelectorAll('dialog[open]')].map(dialog => dialog.id).join() === ${JSON.stringify(id)}`);
    const focused = selector => evaluate(`document.activeElement === ${select(selector)}`);
    await click(history);
    await click(history);
    await until(() => onlyModal('sp-history-modal'), 'Dos activaciones del historial abrieron más de un diálogo.');
    await click('#sp-history-modal a[rel=next]');
    await until(() => evaluate('location.search.includes("page=2") && document.readyState === "complete" && document.querySelectorAll("#sp-history-modal li").length === 2'), 'El historial no cambió a la segunda página.');
    await until(() => onlyModal('sp-history-modal'), 'La paginación dejó el historial cerrado u abrió otro diálogo.');
    await cdp('Input.dispatchKeyEvent', { type: 'keyDown', key: 'Escape', code: 'Escape', windowsVirtualKeyCode: 27 });
    await cdp('Input.dispatchKeyEvent', { type: 'keyUp', key: 'Escape', code: 'Escape', windowsVirtualKeyCode: 27 });
    await until(() => focused(history), 'Escape no devolvió el foco al historial.');
    if (!await onlyModal('') || await evaluate('!!location.hash')) throw new Error('El historial quedó activo al cerrar.');

    await click(history);
    await click(edit);
    await until(() => onlyModal('sp-profile-modal'), 'Historial y perfil se superponen.');
    await click(rewards);
    await until(() => onlyModal('sp-rewards-modal'), 'Perfil y personalización se superponen.');
    await click(closeRewards);
    await until(() => focused(rewards), 'La tienda no devolvió el foco a Personalizar.');
    await click(edit);
    await evaluate(`(() => {
        const input = document.querySelector('#modal-display-name');
        input.value = 'Apodo ficticio V6.5';
        input.form.requestSubmit();
    })()`);
    await until(() => onlyModal('sp-profile-modal'), 'Guardar preferencias abrió más de un diálogo.');
    await until(() => evaluate('document.querySelector("#sp-profile-modal[open] [role=status]")?.textContent.includes("Preferencias guardadas") && document.querySelectorAll("dialog[open]").length === 1'), 'No apareció una sola confirmación de guardado.');
    await click('[data-close-modal="sp-profile-modal"]');
    await until(() => focused(edit), 'La edición no devolvió el foco a su botón.');

    await setMotion('no-preference');
    await until(() => evaluate(`['.sp-hero-avatar-ring', '.sp-xp-fill', '.foxy-trigger'].every(selector =>
        getComputedStyle(document.querySelector(selector)).animationName !== 'none')`), 'Se perdieron las animaciones de V6.5.');
    await setMotion('reduce');
    await until(() => evaluate(`['.sp-hero-avatar-ring', '.sp-xp-fill', '.foxy-trigger'].every(selector =>
        getComputedStyle(document.querySelector(selector)).animationName === 'none')`), 'Se animó el panel con movimiento reducido.');
    await outfit(closed, 'foxy-book.png');
    const base = await evaluate(`(() => {
        const picture = ${closed};
        return [picture.width >= 80, getComputedStyle(picture).backgroundColor === 'rgba(0, 0, 0, 0)',
            getComputedStyle(document.body).backgroundColor === 'rgb(247, 246, 240)'];
    })()`);
    if (String(base) !== 'true,true,true') throw new Error('Mascota sin traje o tema inicial incorrectos: ' + base);

    await clickAt('.foxy-widget > summary');
    await outfit(open, 'foxy-book.png');
    await click(edit);
    await assertDialogs('sp-profile-modal');
    if (await evaluate('document.querySelector("[data-foxy-widget]").open')) throw new Error('Foxy quedó desplegado detrás del modal.');
    await clickAt('[data-close-modal="sp-profile-modal"]');
    await clickAt('.foxy-widget > summary');
    if (await evaluate(`getComputedStyle(${select('.foxy-widget > summary')}).display !== 'none'`)) {
        throw new Error('Foxy aparece dos veces con el chat abierto.');
    }
    await evaluate(`(() => {
        const send = window.fetch;
        window.fetch = async (...args) => {
            const response = await send(...args);
            if (!String(args[0]).endsWith('/ayuda/estudiante')) return response;
            return new Promise(resolve => { window.qaFinishFoxy = () => resolve(response); });
        };
    })()`);
    await clickAt('[data-fw-input]');
    await cdp('Input.insertText', { text: '¿Puedo descansar?' });
    await cdp('Input.dispatchKeyEvent', { type: 'keyDown', key: 'Enter', code: 'Enter', windowsVirtualKeyCode: 13, text: '\r' });
    await cdp('Input.dispatchKeyEvent', { type: 'keyUp', key: 'Enter', code: 'Enter', windowsVirtualKeyCode: 13 });
    await until(() => evaluate(`${form}.hasAttribute('aria-busy') && !!document.querySelector('[data-msg-status="thinking"]')
        && getComputedStyle(document.querySelector('.fw-bubble--typing span')).animationName === 'none'
        && ${field}.value === '¿Puedo descansar?' && typeof qaFinishFoxy === 'function'`),
        'Enter no envió el texto o el campo se borró durante la solicitud.');
    await finishResponse();
    await until(() => evaluate(`${chat}.textContent.includes('retomar tu partida guardada') && !${field}.value
        && !document.querySelector('[data-msg-status="thinking"], [data-fw-form][aria-busy]')`), 'No llegó la ayuda o quedó el indicador pendiente.');

    await clickAt('[data-fw-input]');
    await cdp('Input.insertText', { text: 'Hola, Foxy' });
    await clickAt('[data-fw-form] [type=submit]');
    await until(() => evaluate(`${form}.hasAttribute('aria-busy') && ${field}.value === 'Hola, Foxy'`), 'El botón no inició el envío.');
    await finishResponse();
    await until(() => evaluate(`${chat}.textContent.includes('¡Hola!')`), 'Foxy no respondió al saludo.');
    await clickAt('.fw-quick-toggle');
    await clickAt('[data-fw-topic="start"]');
    await finishResponse();
    await until(() => evaluate(`${chat}.textContent.includes('prueba el primer desafío')`), 'La ayuda rápida dejó de responder.');
    await reloadPage();
    await until(() => evaluate(`${chat}?.textContent.includes('retomar tu partida guardada') && ${chat}.textContent.includes('¡Hola!')`),
        'El historial supervisado no persistió.');
    await until(() => evaluate('document.body.hasAttribute("data-dialogs-managed")'), 'El gestor no se inició tras recargar el historial de Foxy.');

    await clickAt('#sp-theme-toggle');
    const allDark = `document.documentElement.dataset.colorMode === 'dark' && getComputedStyle(document.body).colorScheme === 'dark'
        && ['#sp-profile-modal','#sp-rewards-modal','#sp-history-modal','#sp-exit-dialog','.foxy-panel'].every(selector =>
            getComputedStyle(document.querySelector(selector)).backgroundColor === 'rgb(29, 51, 48)')
        && getComputedStyle(document.querySelector('.sp-main')).backgroundColor === 'rgb(32, 56, 48)'`;
    await until(() => evaluate(allDark), 'El tema oscuro no alcanzó el panel, la tienda, el historial y Foxy.');
    if (!await evaluate(`document.querySelectorAll('#sp-theme-toggle, select[name=theme]').length === 1
        && !!document.querySelector('.sp-topbar #sp-theme-toggle')`)) throw new Error('El tema tiene un control fuera de la barra superior.');
    for (const trigger of [history, edit, '[data-exit-modal]']) {
        await click(trigger);
        await until(() => evaluate(`document.querySelectorAll('dialog[open]').length === 1
            && getComputedStyle(document.querySelector('dialog[open]')).backgroundColor === 'rgb(29, 51, 48)'`),
            'El diálogo abierto no respetó el modo oscuro: ' + trigger);
        await click('dialog[open] [data-close-modal]');
        await until(() => focused(trigger), 'El foco no volvió al cerrar el diálogo oscuro.');
    }
    await click(rewards);
    if (await evaluate('!!document.querySelector("#sp-rewards-modal select[name=theme]")')) {
        throw new Error('El selector de tema sigue en la tienda.');
    }
    async function saveReward(reward) {
        await evaluate(`(() => {
            const option = document.querySelector('input[name=reward][value="${reward}"]');
            option.checked = true; option.form.requestSubmit();
        })()`);
        await until(() => evaluate('!!document.querySelector("#sp-rewards-modal[open] [role=status]")'), 'La tienda no confirmó el cambio.');
        await click(closeRewards);
    }
    await saveReward('foxy-outfit-astronaut');
    await outfit(closed, 'astronaut.png');
    await clickAt('.foxy-widget > summary');
    await outfit(open, 'astronaut.png');
    const compact = await evaluate(panel + '.getBoundingClientRect().toJSON()');
    await clickAt('[data-fw-expand]');
    const expanded = await evaluate(panel + '.getBoundingClientRect().toJSON()');
    if (expanded.height <= compact.height || expanded.top >= compact.top || expanded.left !== compact.left || expanded.right > width) {
        throw new Error('La expansión no creció hacia arriba dentro del ancho disponible.');
    }
    await clickAt('[data-fw-expand]');
    if (width === 360) await dragFoxy(cdp, evaluate, -42, 20);
    const before = await evaluate(panel + '.getBoundingClientRect().toJSON()');
    await dragFoxy(cdp, evaluate, 38, -48);
    const after = await evaluate(panel + '.getBoundingClientRect().toJSON()');
    if (after.width < before.width + 10 || after.height < before.height + 10 || after.right > width || after.top < 0
        || Math.abs(after.bottom - before.bottom) > 2 || Math.abs(after.left - before.left) > 2) {
        throw new Error('El tirador no amplió el chat en diagonal desde su anclaje.');
    }
    await clickAt('.foxy-close-btn');
    await reloadPage();
    await until(() => evaluate(allDark), 'El tema global no persistió tras recargar.');
    await outfit(closed, 'astronaut.png');
    await leaveProfile();
    await startProfile(3, 'adolescente');
    await outfit(closed, 'foxy-book.png');
    if (await evaluate(`${chat}.textContent.includes('retomar tu partida guardada')`)) throw new Error('El historial cruzó perfiles.');
    await clickAt('.foxy-widget > summary');
    await evaluate(`${field}.value = '¿Puedo descansar?'; ${form}.requestSubmit()`);
    await until(() => evaluate(`${chat}.textContent.includes('retoma el objetivo cuando te sea útil')`), 'El perfil adolescente recibió otra ayuda.');
    await leaveProfile();
    await startProfile(2, 'infantil');
    await clickAt('.foxy-widget > summary');
    await evaluate(`${field}.value = '¿Puedo descansar?'; ${form}.requestSubmit()`);
    await until(() => evaluate(`${chat}.textContent.includes('Suelta la pantalla, descansa y vuelve cuando estés listo')`), 'El perfil infantil recibió otra ayuda.');
    await leaveProfile();
    await startProfile(1, 'preadolescente');
    await outfit(closed, 'astronaut.png');
    await until(ready, 'El perfil no terminó de cargar.');
    await click(rewards);
    await saveReward('foxy-outfit-none');
    await outfit(closed, 'foxy-book.png');
    await reloadPage();
    await outfit(closed, 'foxy-book.png');
    await clickAt('.foxy-widget > summary');
    await outfit(open, 'foxy-book.png');
    console.log(`Chrome ${width}px /modo-supervisado: diálogos y foco, paginación, tema global, movimiento reducido, chat supervisado, arrastre diagonal y vestuario por perfil.`);
}

async function dragFoxy(cdp, evaluate, dx, dy) {
    const point = await evaluate(`(() => {
        const handle = document.querySelector('[data-fw-resize]').getBoundingClientRect();
        const x = handle.x + handle.width / 2;
        const y = handle.y + handle.height / 2;
        return { x, y, hit: !!document.elementFromPoint(x, y)?.closest('[data-fw-resize]') };
    })()`);
    if (!point.hit) throw new Error('Chrome no puede alcanzar el tirador de Foxy: ' + JSON.stringify(point));
    await cdp('Input.dispatchMouseEvent', { type: 'mousePressed', x: point.x, y: point.y, button: 'left', buttons: 1, clickCount: 1 });
    const end = { x: point.x + dx, y: point.y + dy };
    await cdp('Input.dispatchMouseEvent', { type: 'mouseMoved', ...end, button: 'left', buttons: 1 });
    await evaluate('new Promise(resolve => requestAnimationFrame(() => resolve(true)))');
    await cdp('Input.dispatchMouseEvent', { type: 'mouseReleased', ...end, button: 'left', clickCount: 1 });
}
