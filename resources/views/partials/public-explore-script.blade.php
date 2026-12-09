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

})();
</script>
