<script>
(() => {
    const key = 'lumina.colorMode';
    const modes = ['system', 'day', 'night'];
    const media = matchMedia('(prefers-color-scheme: dark)');
    const normalize = value => value === 'dark' ? 'night' : value === 'light' ? 'day' : modes.includes(value) ? value : 'system';
    let mode = 'system';
    const read = () => {
        try { mode = normalize(localStorage.getItem(key)); } catch {}
    };
    const apply = () => {
        document.documentElement.dataset.colorMode = mode === 'night' || (mode === 'system' && media.matches) ? 'dark' : 'light';
        document.dispatchEvent(new Event('lumina:color-mode'));
    };
    const set = value => {
        mode = normalize(value);
        try { localStorage.setItem(key, mode); } catch {}
        apply();
    };
    const bindToggle = id => {
        const button = document.getElementById(id);
        if (!button) return;
        const labels = { system: 'Tema automático', day: 'Tema claro', night: 'Tema oscuro' };
        const icons = { system: '◑', day: '☀', night: '☾' };
        const show = () => {
            button.textContent = icons[mode];
            button.setAttribute('aria-label', labels[mode]);
            button.title = labels[mode];
        };
        button.addEventListener('click', () => set(modes[(modes.indexOf(mode) + 1) % modes.length]));
        document.addEventListener('lumina:color-mode', show);
        show();
    };
    window.luminaTheme = { current: () => mode, set, bindToggle };
    const sync = () => { read(); apply(); };
    window.addEventListener('pageshow', sync);
    window.addEventListener('storage', event => { if (event.key === key || event.key === null) sync(); });
    media.addEventListener('change', apply);
    sync();
})();
</script>
