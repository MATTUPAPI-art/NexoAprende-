<fieldset data-background-fields>
    <legend>Fondo del panel</legend>
    <label>Color
        <select name="background">
            <option value="">Predeterminado</option>
            @foreach (\App\Services\DashboardPreferences::COLORS as $key => [$label, $color])
                <option value="{{ $key }}" data-color="{{ $color }}" @selected(old('background', $preferences['background'] ?? '') === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </label>
    <label>Intensidad <input type="range" name="intensity" min="0" max="100" value="{{ old('intensity', $preferences['intensity'] ?? 45) }}"></label>
    <button type="button" data-background-reset>Restablecer fondo</button>
    <p data-background-preview aria-hidden="true" style="min-height:3rem;border:1px solid currentColor;border-radius:.5rem">Vista previa</p>
</fieldset>
<script>
(() => {
    const fields = document.currentScript.previousElementSibling;
    const color = fields.querySelector('select');
    const intensity = fields.querySelector('input');
    const preview = fields.querySelector('[data-background-preview]');
    const render = () => {
        const shade = color.selectedOptions[0]?.dataset.color;
        const dark = document.documentElement.dataset.colorMode === 'dark';
        preview.style.color = dark ? '#f7f6f0' : '#25342f';
        preview.style.background = dark ? '#172522' : shade
            ? 'radial-gradient(ellipse, white, color-mix(in srgb, ' + shade + ' ' + intensity.value + '%, white))' : '#f7f6f0';
    };
    fields.addEventListener('input', render);
    document.addEventListener('lumina:color-mode', render);
    fields.querySelector('[data-background-reset]').addEventListener('click', () => {
        color.value = '';
        intensity.value = '45';
        render();
    });
    render();
})();
</script>
