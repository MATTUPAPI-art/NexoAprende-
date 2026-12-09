export function scoreBounce(launch) {
    if (!launch || launch.bounces >= 6) return 0;
    launch.bounces++;
    return launch.bounces === 1 ? 1 : launch.bounces === 6 ? 2 : 0;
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
    let score = 0, record = 0, waiting = 0, tick = 0;
    let time = 0, paused = false, ended = false, accessible = false;
    let inView = false;
    new IntersectionObserver(([entry]) => { inView = entry.isIntersecting; }).observe(canvas);
    try { record = Math.max(0, Number(localStorage.getItem(recordKey)) || 0); } catch { /* storage may be blocked */ }

    function points(amount) {
        score += amount;
        if (score > record) {
            record = score;
            try { localStorage.setItem(recordKey, String(record)); } catch { /* keep an in-memory record */ }
        }
        output.value = score;
        recordOutput.value = record;
    }

    function reset() {
        score = 0;
        waiting = 3 + Math.random() * 5;
        tick = 0;
        ended = false;
        alien = null;
        grabbed = null;
        rules.open = false;
        status.textContent = '';
        points(0);
        capture.disabled = true;
        launch.disabled = paused;
        fit();
    }

    function fit() {
        if (accessible || !ctx) return;
        const bounds = canvas.getBoundingClientRect();
        if (!bounds.width || !bounds.height) return;
        width = bounds.width;
        height = bounds.height;
        const scale = Math.min(window.devicePixelRatio || 1, 2);
        canvas.width = width * scale;
        canvas.height = height * scale;
        ctx.setTransform(scale, 0, 0, scale, 0, 0);
        objects = categories[category.value].map((id, index) => {
            const item = catalog.find(entry => entry.id === id);
            return { ...item, r: Math.min(item.r, width / 9), x: width * (index + 1) / 4, y: height * .5,
                vx: (index - 1) * .8, vy: index % 2 ? -.7 : .7, launch: null };
        });
        grabbed = null;
    }

    function mode() {
        accessible = !ctx || motion.matches || assisted.checked;
        assisted.checked = accessible;
        assisted.disabled = motion.matches || !ctx;
        canvas.hidden = accessible;
        controls.hidden = !accessible;
        reset();
    }

    function finish() {
        ended = true;
        alien = null;
        status.textContent = 'Flojera llegó a seis rebotes. Ronda terminada con ' + score + ' puntos.';
        launch.disabled = true;
        capture.disabled = true;
        rules.open = true;
    }

    function catchAlien() {
        if (!alien || paused || ended) return;
        alien = null;
        waiting = 2 + Math.random() * 6;
        capture.disabled = true;
        status.textContent = 'Atrapaste a Flojera. Ganaste 5 puntos.';
        points(5);
    }

    function floatAlien() {
        const direction = Math.random() > .5 ? 1 : -1;
        alien = { x: direction > 0 ? 20 : width - 20, y: 30 + Math.random() * Math.max(0, height - 60),
            vx: direction * 4.6, vy: (Math.random() - .5) * 8, r: 16, bounces: 0 };
        status.textContent = '¡Apareció Flojera! Atrápalo antes de su sexto rebote.';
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

    function collide(a, b) {
        const dx = b.x - a.x, dy = b.y - a.y;
        const distance = Math.hypot(dx, dy);
        const gap = a.r + b.r - distance;
        if (gap <= 0 || !distance || a === grabbed?.item || b === grabbed?.item) return;
        const ux = dx / distance, uy = dy / distance;
        a.x -= ux * gap / 2; a.y -= uy * gap / 2;
        b.x += ux * gap / 2; b.y += uy * gap / 2;
        const impact = (a.vx - b.vx) * ux + (a.vy - b.vy) * uy;
        if (impact > 0) {
            a.vx -= impact * ux; a.vy -= impact * uy;
            b.vx += impact * ux; b.vy += impact * uy;
            points(scoreBounce(a.launch) + scoreBounce(b.launch));
        }
    }

    function advance(unit) {
        time += unit;
        for (const [index, item] of objects.entries()) {
            if (item === grabbed?.item) continue;
            item.vx *= item.launch ? .998 : .982;
            item.vy *= item.launch ? .998 : .982;
            item.vy += Math.sin(time / (65 + index * 11) + index) * .028 * unit;
            item.vx += Math.cos(time / 130 + index) * .024 * unit;
            item.x += item.vx * unit;
            item.y += item.vy * unit;
            if (walls(item, .9)) points(scoreBounce(item.launch));
            if (item.launch && Math.hypot(item.vx, item.vy) < .65) item.launch = null;
        }
        for (let i = 0; i < objects.length; i++) for (let j = i + 1; j < objects.length; j++) collide(objects[i], objects[j]);
        if (!alien && (waiting -= unit / 60) <= 0) floatAlien();
        if (!alien) return;
        alien.x += alien.vx * unit;
        alien.y += alien.vy * unit;
        if (walls(alien, 1)) {
            alien.bounces++;
            alien.vy += (Math.random() - .5) * 1.5;
            if (alien.bounces === 6) finish();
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
        if (paused || ended || !event.isPrimary || event.button !== 0) return;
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
        item.launch = scale ? { bounces: 0 } : null;
    });
    canvas.addEventListener('lostpointercapture', () => { grabbed = null; });

    launch.addEventListener('click', () => {
        if (paused || ended) return;
        const flight = { bounces: 0 };
        tick++;
        const rebounds = tick % 3 === 0 ? 6 : 1;
        for (let i = 0; i < rebounds; i++) points(scoreBounce(flight));
        status.textContent = 'Lanzamiento con ' + rebounds + (rebounds === 1 ? ' rebote.' : ' rebotes.');
        if (alien && ++alien.bounces === 6) finish();
        else if (alien) status.textContent += ' Flojera rebotó ' + alien.bounces + ' de 6 veces.';
        else if (tick % 2 === 0) {
            alien = { bounces: 0 };
            capture.disabled = false;
            status.textContent += ' Apareció Flojera.';
        }
    });
    capture.addEventListener('click', catchAlien);
    pause.addEventListener('click', () => {
        paused = !paused;
        grabbed = null;
        pause.textContent = paused ? 'Reanudar' : 'Pausar';
        pause.setAttribute('aria-pressed', String(paused));
        launch.disabled = paused || ended;
        capture.disabled = paused || !alien;
    });
    root.querySelector('[data-pg-reset]').addEventListener('click', reset);
    category.addEventListener('change', reset);
    assisted.addEventListener('change', mode);
    motion.addEventListener('change', () => { assisted.checked = motion.matches; mode(); });
    window.addEventListener('resize', () => { if (!accessible) fit(); });
    let last = 0;
    function frame(now) {
        const unit = Math.min(2, (now - (last || now)) / 16.667);
        last = now;
        if (!accessible && inView) {
            if (!paused && !ended) advance(unit);
            draw();
        }
        requestAnimationFrame(frame);
    }
    mode();
    requestAnimationFrame(frame);
}

if (typeof document !== 'undefined') document.querySelectorAll('[data-playground]').forEach(setup);
