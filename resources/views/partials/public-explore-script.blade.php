<script>
(() => {
    document.querySelector('[data-public-practice]').addEventListener('click', event => {
        const target = event.target.closest('button[data-example-answer]');
        if (!target) return;
        target.closest('article').querySelector('[role=status]').textContent = target.dataset.exampleAnswer === 'true'
            ? '¡Correcto!' : 'Puedes mirar la consigna y probar otra vez.';
    });

    const picker = document.querySelector('#lumina-color-mode');
    const options = { day: 'light', night: 'dark', system: 'system' };
    const syncPicker = () => { picker.value = options[luminaTheme.current()]; };
    document.addEventListener('lumina:color-mode', syncPicker);
    picker.addEventListener('change', () => luminaTheme.set(picker.value));
    syncPicker();

})();
</script>
