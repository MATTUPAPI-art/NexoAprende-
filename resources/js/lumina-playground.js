export function scoreBounce(launch) {
    if (!launch || launch.bounces >= 6) return 0;
    launch.bounces++;
    return launch.bounces === 1 ? 1 : launch.bounces === 6 ? 2 : 0;
}

export function bounceAward(launch) {
    const delta = scoreBounce(launch);
    return delta ? { kind: 'launch', id: launch.id, value: launch.bounces === 1 ? 1 : 3, delta } : null;
}

const categories = {
    planets: ['planet-green', 'planet-purple', 'planet-orange'],
    animals: ['cat', 'rabbit', 'bear'],
    balls: ['ball-red', 'ball-blue', 'ball-yellow'],
};
const recordKey = 'lumina.playground.record';

function setup(root) {
    const canvas = root.querySelector('canvas');
    const ctx = canvas.getContext('2d');
    const category = root.querySelector('#pg-category');
    const pause = root.querySelector('[data-pg-pause]');
    const assisted = root.querySelector('[data-pg-static]');
    const controls = root.querySelector('[data-pg-alternative]');
    const launch = root.querySelector('[data-pg-launch]');
    const capture = root.querySelector('[data-pg-catch]');
    const output = root.querySelector('[data-pg-score]');
    const recordOutput = root.querySelector('[data-pg-record]');
    const status = root.querySelector('[data-pg-status]');
    const rules = root.querySelector('[data-pg-rules]');
    const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const catalog = JSON.parse(root.querySelector('[data-pg-assets]').textContent);
    const sprites = new Map(catalog.map(item => {
        const image = new Image();
        if (item.src) image.src = item.src;
        return [item.id, image];
    }));
    let width = 1, height = 1, objects = [], grabbed = null, alien = null;
    let score = 0, record = 0, waiting = 0, serial = 0;
    let time = 0, paused = false, ended = false, accessible = false;
    let started = false, requestedAccessible = assisted.checked, activeCategory = category.value;
    const contacts = new Set();
    let inView = false;
    new IntersectionObserver(([entry]) => { inView = entry.isIntersecting; }).observe(root);
    try { record = Math.max(0, Number(localStorage.getItem(recordKey)) || 0); } catch { /* storage may be blocked */ }

    function updateScore(award = null) {
        if (award) score += award.delta;
        if (score > record) {
            record = score;
            try { localStorage.setItem(recordKey, String(record)); } catch { /* keep an in-memory record */ }
        }
        output.value = score;
        recordOutput.value = record;
        if (award) root.dispatchEvent(new CustomEvent('lumina:playground-score', { bubbles: true, detail: { ...award, score } }));
    }

    function syncControls() {
        launch.disabled = paused || ended || objects.every(item => item.launch);
        capture.disabled = paused || ended || !alien;
    }

    function recordBounce(item) {
        const award = bounceAward(item.launch);
        if (award) updateScore(award);
    }

    function reset() {
        score = 0;
        waiting = 3 + Math.random() * 5;
        started = false;
        ended = false;
        alien = null;
        grabbed = null;
        rules.open = false;
        status.textContent = '';
        updateScore();
        fit(true);
        syncControls();
    }

    function fit(rebuild = false) {
        const bounds = canvas.getBoundingClientRect();
        const oldWidth = width;
        const oldHeight = height;
        width = bounds.width || Math.max(1, canvas.parentElement.clientWidth);
        height = bounds.height || (window.matchMedia('(max-width: 600px)').matches ? 300 : 420);
        if (!accessible && ctx) {
            const scale = Math.min(window.devicePixelRatio || 1, 2);
            canvas.width = width * scale;
            canvas.height = height * scale;
            ctx.setTransform(scale, 0, 0, scale, 0, 0);
        }
        for (const item of [...objects, ...(alien ? [alien] : [])]) {
            item.x = Math.min(width - item.r, Math.max(item.r, item.x * width / oldWidth));
            item.y = Math.min(height - item.r, Math.max(item.r, item.y * height / oldHeight));
        }
        if (!rebuild) return;
        contacts.clear();
        objects = categories[activeCategory].map((id, index) => {
            const item = catalog.find(entry => entry.id === id);
            return { ...item, r: Math.min(item.r, width / 9), x: width * (index + 1) / 4, y: height * .5,
                vx: (index - 1) * .8, vy: index % 2 ? -.7 : .7, launch: null };
        });
        grabbed = null;
    }

    function mode() {
        accessible = !ctx || motion.matches || requestedAccessible;
        assisted.checked = accessible;
        assisted.disabled = motion.matches || !ctx;
        canvas.hidden = accessible;
        controls.hidden = !accessible;
        grabbed = null;
        fit();
        syncControls();
    }

    function finish() {
        ended = true;
        alien = null;
        status.textContent = 'Flojera llegó a seis rebotes. Ronda terminada con ' + score + ' puntos.';
        syncControls();
        rules.open = true;
    }

    function catchAlien() {
        if (!alien || paused || ended) return;
        const id = alien.id;
        alien = null;
        waiting = 2 + Math.random() * 6;
        status.textContent = 'Atrapaste a Flojera. Ganaste 5 puntos.';
        updateScore({ kind: 'catch', id, value: 5, delta: 5 });
        syncControls();
    }

    function floatAlien() {
        const direction = Math.random() > .5 ? 1 : -1;
        alien = { id: ++serial, x: direction > 0 ? 20 : width - 20, y: 30 + Math.random() * Math.max(0, height - 60),
            vx: direction * 4.6, vy: (Math.random() - .5) * 8, r: 16, bounces: 0 };
        status.textContent = '¡Apareció Flojera! Atrápalo antes de su sexto rebote.';
        syncControls();
    }

    function walls(item, factor) {
        const right = width - item.r;
        const bottom = height - item.r;
        const hitX = (item.x <= item.r && item.vx < 0) || (item.x >= right && item.vx > 0);
        const hitY = (item.y <= item.r && item.vy < 0) || (item.y >= bottom && item.vy > 0);
        item.x = Math.min(right, Math.max(item.r, item.x));
        item.y = Math.min(bottom, Math.max(item.r, item.y));
        if (hitX) item.vx *= -factor;
        if (hitY) item.vy *= -factor;
        return hitX || hitY;
    }

    function collide(a, b, key) {
        const dx = b.x - a.x, dy = b.y - a.y;
        const distance = Math.hypot(dx, dy);
        const gap = a.r + b.r - distance;
        if (gap < -2) contacts.delete(key);
        if (gap <= 0 || !distance || a === grabbed?.item || b === grabbed?.item) return;
        const ux = dx / distance, uy = dy / distance;
        a.x -= ux * gap / 2; a.y -= uy * gap / 2;
        b.x += ux * gap / 2; b.y += uy * gap / 2;
        const impact = (a.vx - b.vx) * ux + (a.vy - b.vy) * uy;
        if (impact > 0) {
            a.vx -= impact * ux; a.vy -= impact * uy;
            b.vx += impact * ux; b.vy += impact * uy;
            if (!contacts.has(key)) {
                recordBounce(a);
                recordBounce(b);
                contacts.add(key);
            }
        }
    }

    function advance(unit) {
        time += unit;
        for (const [index, item] of objects.entries()) {
            if (item === grabbed?.item) continue;
            const drag = Math.pow(item.launch ? .998 : .982, unit);
            item.vx *= drag;
            item.vy *= drag;
            item.vy += Math.sin(time / (65 + index * 11) + index) * .028 * unit;
            item.vx += Math.cos(time / 130 + index) * .024 * unit;
            item.x += item.vx * unit;
            item.y += item.vy * unit;
            if (walls(item, .9)) recordBounce(item);
            if (item.launch && Math.hypot(item.vx, item.vy) < .65) {
                item.launch = null;
                syncControls();
            }
        }
        for (let i = 0; i < objects.length; i++) for (let j = i + 1; j < objects.length; j++) collide(objects[i], objects[j], i * objects.length + j);
        if (!started) return;
        if (!alien && (waiting -= unit / 60) <= 0) floatAlien();
        if (!alien) return;
        alien.x += alien.vx * unit;
        alien.y += alien.vy * unit;
        if (walls(alien, 1)) {
            alien.bounces++;
            alien.vy += (Math.random() - .5) * 1.5;
            if (alien.bounces === 6) finish();
            else if (accessible) status.textContent = 'Flojera lleva ' + alien.bounces + ' de 6 rebotes.';
        }
    }

    function draw() {
        ctx.clearRect(0, 0, width, height);
        for (const item of objects) {
            ctx.save();
            if (item === grabbed?.item) {
                ctx.shadowColor = '#ffd986';
                ctx.shadowBlur = 21;
            }
            const image = sprites.get(item.id);
            if (image?.naturalWidth) {
                ctx.drawImage(image, item.x - item.r, item.y - item.r, item.r * 2, item.r * 2);
            } else {
                const shine = ctx.createRadialGradient(item.x - item.r * .35, item.y - item.r * .35, 1, item.x, item.y, item.r);
                shine.addColorStop(0, '#fff9e7'); shine.addColorStop(.48, item.color); shine.addColorStop(1, '#172522');
                ctx.fillStyle = shine;
                ctx.beginPath();
                ctx.arc(item.x, item.y, item.r, 0, Math.PI * 2);
                ctx.fill();
            }
            ctx.restore();
        }
        if (alien) {
            const sprite = sprites.get('flojera');
            if (sprite?.naturalWidth) {
                ctx.drawImage(sprite, alien.x - alien.r, alien.y - alien.r, alien.r * 2, alien.r * 2);
                return;
            }
            ctx.fillStyle = '#94e69a';
            ctx.beginPath(); ctx.ellipse(alien.x, alien.y, alien.r, 12, 0, 0, Math.PI * 2); ctx.fill();
            ctx.fillStyle = '#172522';
            for (const x of [-5, 5]) { ctx.beginPath(); ctx.arc(alien.x + x, alien.y - 2, 2, 0, Math.PI * 2); ctx.fill(); }
        }
    }

    function point(event) {
        const bounds = canvas.getBoundingClientRect();
        return { x: event.clientX - bounds.left, y: event.clientY - bounds.top };
    }
    canvas.addEventListener('pointerdown', event => {
        if (accessible || paused || ended || grabbed || !event.isPrimary || event.button !== 0) return;
        const p = point(event);
        if (alien && Math.hypot(p.x - alien.x, p.y - alien.y) <= alien.r + 8) {
            catchAlien();
            return;
        }
        const item = [...objects].reverse().find(body => Math.hypot(p.x - body.x, p.y - body.y) <= body.r);
        if (!item) return;
        grabbed = { item, id: event.pointerId, p, age: event.timeStamp, vx: 0, vy: 0 };
        item.launch = null;
        canvas.setPointerCapture(event.pointerId);
    });
    canvas.addEventListener('pointermove', event => {
        if (grabbed?.id !== event.pointerId) return;
        const p = point(event);
        const dt = Math.max(8, event.timeStamp - grabbed.age);
        grabbed.vx = (p.x - grabbed.p.x) * 16 / dt;
        grabbed.vy = (p.y - grabbed.p.y) * 16 / dt;
        grabbed.p = p; grabbed.age = event.timeStamp;
        grabbed.item.x = p.x; grabbed.item.y = p.y;
    });
    canvas.addEventListener('pointerup', event => {
        if (grabbed?.id !== event.pointerId) return;
        const { item, vx, vy, age } = grabbed;
        grabbed = null;
        const speed = Math.hypot(vx, vy);
        const scale = event.timeStamp - age < 180 && speed >= 1.2 ? Math.min(1, 24 / speed) : 0;
        item.vx = vx * scale; item.vy = vy * scale;
        if (scale) {
            started = true;
            item.launch = { id: ++serial, bounces: 0 };
        }
    });
    canvas.addEventListener('lostpointercapture', event => { if (grabbed?.id === event.pointerId) grabbed = null; });

    launch.addEventListener('click', () => {
        if (!accessible || paused || ended) return;
        const item = objects.find(body => !body.launch);
        if (!item) return;
        started = true;
        item.vx = item.x < width / 2 ? -18 : 18;
        item.vy = item.y < height / 2 ? -7 : 7;
        item.launch = { id: ++serial, bounces: 0 };
        status.textContent = 'Objeto lanzado.';
        syncControls();
    });
    capture.addEventListener('click', () => { if (accessible) catchAlien(); });
    controls.addEventListener('keydown', event => { if (event.repeat) event.preventDefault(); });
    if (pause) pause.addEventListener('click', () => {
        paused = !paused;
        grabbed = null;
        pause.textContent = paused ? 'Reanudar' : '⏸ Pausar';
        pause.setAttribute('aria-pressed', String(paused));
        syncControls();
    });
    root.querySelector('[data-pg-reset]').addEventListener('click', reset);
    category.addEventListener('change', () => {
        if (category.value === activeCategory) return;
        activeCategory = category.value;
        fit(true);
        syncControls();
    });
    assisted.addEventListener('change', () => { requestedAccessible = assisted.checked; mode(); });
    motion.addEventListener('change', mode);
    window.addEventListener('resize', () => fit());
    let last = 0;
    function frame(now) {
        const unit = Math.min(2, (now - (last || now)) / 16.667);
        last = now;
        if (inView) {
            if (!paused && !ended && unit > 0) {
                const steps = Math.ceil(unit);
                for (let i = 0; i < steps && !ended; i++) advance(unit / steps);
            }
            if (!accessible) draw();
        }
        requestAnimationFrame(frame);
    }
    mode();
    reset();
    requestAnimationFrame(frame);
}

if (typeof document !== 'undefined') document.querySelectorAll('[data-playground]').forEach(setup);
