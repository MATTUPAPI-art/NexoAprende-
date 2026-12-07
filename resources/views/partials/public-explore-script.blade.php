<script>
(() => {
    document.querySelector('[data-public-practice]').addEventListener('click', event => {
        const target = event.target.closest('button[data-example-answer]');
        if (!target) return;
        target.closest('article').querySelector('[role=status]').textContent = target.dataset.exampleAnswer === 'true'
            ? '¡Correcto!' : 'Puedes mirar la consigna y probar otra vez.';
    });

    const picker = document.querySelector('#lumina-color-mode');
    const dark = window.matchMedia('(prefers-color-scheme: dark)');
    const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
    try { picker.value = localStorage.getItem('lumina.colorMode') || 'system'; } catch {}
    if (!['light', 'dark', 'system'].includes(picker.value)) picker.value = 'system';
    const setTheme = () => {
        document.documentElement.dataset.colorMode = picker.value === 'system' ? (dark.matches ? 'dark' : 'light') : picker.value;
    };
    picker.addEventListener('change', () => {
        try { localStorage.setItem('lumina.colorMode', picker.value); } catch {}
        setTheme();
    });
    dark.addEventListener('change', setTheme);
    setTheme();

    const board = document.querySelector('[data-orbit]');
    const canvas = board.querySelector('canvas');
    const context = canvas.getContext('2d');
    const button = board.querySelector('[data-orbit-toggle]');
    const status = board.querySelector('[data-orbit-status]');
    if (!context) { button.disabled = true; return; }
    const balls = [
        [90, 70, 28, '#176B5B', 48, 26], [210, 126, 36, '#D99A45', -27, 35],
        [330, 70, 24, '#4E9E87', 30, -35], [450, 149, 30, '#BF7446', -38, -24]
    ].map(([x, y, radius, color, vx, vy]) => ({ x, y, radius, color, vx, vy }));
    let running = false;
    let frame = 0;
    let last = 0;

    function draw() {
        context.clearRect(0, 0, canvas.width, canvas.height);
        for (const b of balls) {
            const shine = context.createRadialGradient(b.x - b.radius * .4, b.y - b.radius * .4, 1, b.x, b.y, b.radius);
            shine.addColorStop(0, '#fff9e7');
            shine.addColorStop(.46, b.color);
            shine.addColorStop(1, '#172522');
            context.beginPath();
            context.shadowColor = '#17252266'; context.shadowBlur = 8; context.shadowOffsetY = 5;
            context.fillStyle = shine;
            context.arc(b.x, b.y, b.radius, 0, Math.PI * 2);
            context.fill();
        }
    }

    function tick(now) {
        if (!running) return;
        const dt = last ? Math.min((now - last) / 1000, .035) : 0;
        last = now;
        for (const b of balls) {
            for (const [position, speed, bound] of [['x', 'vx', canvas.width], ['y', 'vy', canvas.height]]) {
                b[position] += b[speed] * dt;
                if (b[position] < b.radius || b[position] > bound - b.radius) {
                    b[position] = Math.max(b.radius, Math.min(bound - b.radius, b[position]));
                    b[speed] *= -1;
                }
            }
        }
        balls.forEach((a, i) => balls.slice(i + 1).forEach(b => {
            const dist = Math.hypot(b.x - a.x, b.y - a.y);
            if (!dist || dist >= a.radius + b.radius) return;
            const nx = (b.x - a.x) / dist;
            const ny = (b.y - a.y) / dist;
            const overlap = (a.radius + b.radius - dist) / 2;
            a.x -= nx * overlap; a.y -= ny * overlap;
            b.x += nx * overlap; b.y += ny * overlap;
            const impact = (a.vx - b.vx) * nx + (a.vy - b.vy) * ny;
            if (impact > 0) {
                a.vx -= impact * nx; a.vy -= impact * ny;
                b.vx += impact * nx; b.vy += impact * ny;
            }
        }));
        draw();
        frame = requestAnimationFrame(tick);
    }

    function pause() {
        running = false;
        last = 0;
        cancelAnimationFrame(frame);
        button.setAttribute('aria-pressed', 'false');
        button.textContent = 'Animar bolitas';
        button.disabled = motion.matches;
        status.textContent = motion.matches ? 'Movimiento reducido: vista estática' : 'En pausa';
    }

    button.addEventListener('click', () => {
        if (running || motion.matches) { pause(); return; }
        running = true;
        button.setAttribute('aria-pressed', 'true');
        button.textContent = 'Pausar bolitas';
        status.textContent = 'En movimiento';
        frame = requestAnimationFrame(tick);
    });
    canvas.addEventListener('pointerdown', event => {
        if (!running) return;
        const rect = canvas.getBoundingClientRect();
        const px = (event.clientX - rect.left) * canvas.width / rect.width;
        const py = (event.clientY - rect.top) * canvas.height / rect.height;
        const ball = balls.find(b => Math.hypot(b.x - px, b.y - py) <= b.radius);
        if (ball) { ball.vx = 70 * (ball.x >= px ? 1 : -1); ball.vy = 42 * (ball.y >= py ? 1 : -1); }
    });
    canvas.addEventListener('keydown', event => {
        const impulse = { ArrowLeft: [-70, 0], ArrowRight: [70, 0], ArrowUp: [0, -50], ArrowDown: [0, 50] }[event.key];
        if (!running || !impulse) return;
        event.preventDefault();
        [balls[0].vx, balls[0].vy] = impulse;
    });
    document.addEventListener('visibilitychange', () => { if (document.hidden) pause(); });
    motion.addEventListener('change', pause);
    pause();
    draw();
})();
</script>
