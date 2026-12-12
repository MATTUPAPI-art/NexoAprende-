@php
    $bgSelected = old('background', $preferences['background'] ?? '');
    $bgIntensity = (int) old('intensity', $preferences['intensity'] ?? 45);
    $bgId = 'bgf-' . substr(md5(uniqid('', true)), 0, 6);
@endphp
<style>
    .bg-picker {
        --bgp-ink: #25342f; --bgp-muted: #53635b; --bgp-line: #d7ded4; --bgp-surface: #ffffff; --bgp-pine: #176b5b;
        display: grid; gap: .9rem; min-width: 0; margin: 0; padding: 1rem 1.1rem 1.1rem;
        border: 1px solid var(--bgp-line); border-radius: 16px; background: var(--bgp-surface); color: var(--bgp-ink);
    }
    [data-color-mode="dark"] .bg-picker { --bgp-ink: #eef6f2; --bgp-muted: #a8c5ba; --bgp-line: #34524a; --bgp-surface: #1d3330; --bgp-pine: #8fd3bd; }
    .bg-picker legend { padding: 0 .35rem; font-weight: 800; font-size: 1rem; }
    .bg-picker .bgp-help { margin: 0; color: var(--bgp-muted); font-size: .85rem; line-height: 1.5; }
    .bg-picker .bgp-swatches { display: flex; flex-wrap: wrap; gap: .55rem; margin: 0; padding: 0; border: 0; }
    .bg-picker .bgp-swatch { position: relative; display: grid; justify-items: center; gap: .3rem; cursor: pointer; font-size: .74rem; font-weight: 700; color: var(--bgp-muted); }
    .bg-picker .bgp-swatch input { position: absolute; inset: 0; width: 100%; height: 100%; margin: 0; opacity: 0; cursor: pointer; }
    .bg-picker .bgp-dot {
        display: grid; place-items: center; width: 44px; height: 44px; border-radius: 50%;
        background: radial-gradient(circle at 50% 40%, #fff 0 22%, var(--swatch) 70%);
        border: 2px solid rgba(0,0,0,.12);
        box-shadow: 0 0 0 3px var(--bgp-surface), 0 0 0 4px transparent;
        transition: transform .2s cubic-bezier(.34,1.56,.64,1), box-shadow .2s ease;
    }
    .bg-picker .bgp-dot--none { background: repeating-linear-gradient(135deg, #f7f6f0 0 6px, #e8ede5 6px 12px); }
    .bg-picker .bgp-dot svg { opacity: 0; color: #25342f; transition: opacity .15s ease; }
    .bg-picker .bgp-swatch:hover .bgp-dot { transform: scale(1.08); }
    .bg-picker .bgp-swatch input:checked + .bgp-dot { box-shadow: 0 0 0 3px var(--bgp-surface), 0 0 0 5px var(--bgp-pine); transform: scale(1.06); }
    .bg-picker .bgp-swatch input:checked + .bgp-dot svg { opacity: 1; }
    .bg-picker .bgp-swatch input:checked ~ .bgp-name { color: var(--bgp-ink); }
    .bg-picker .bgp-swatch input:focus-visible + .bgp-dot { outline: 3px solid var(--bgp-pine); outline-offset: 5px; }
    .bg-picker .bgp-range { display: grid; gap: .35rem; font-weight: 700; font-size: .9rem; }
    .bg-picker .bgp-range-head { display: flex; justify-content: space-between; gap: 1rem; }
    .bg-picker .bgp-range output { font-variant-numeric: tabular-nums; color: var(--bgp-muted); }
    .bg-picker input[type="range"] { display: block; width: 100%; min-height: 28px; margin: 0; padding: 0; border: 0; background: transparent; accent-color: var(--bgp-pine); }
    .bg-picker label { margin: 0; }
    .bg-picker input[type="range"]:disabled { opacity: .45; }
    .bg-picker .bgp-preview {
        display: grid; place-items: center; min-height: 6.5rem; margin: 0; padding: 1rem;
        border: 1px solid var(--bgp-line); border-radius: 14px; text-align: center;
        font-size: .86rem; font-weight: 700; transition: background .3s ease;
    }
    .bg-picker .bgp-preview span { padding: .35rem .75rem; border-radius: 999px; background: rgba(255,255,255,.75); color: #25342f; }
    [data-color-mode="dark"] .bg-picker .bgp-preview span { background: rgba(0,0,0,.35); color: #eef6f2; }
    .bg-picker .bgp-reset {
        justify-self: start; display: inline-flex; align-items: center; gap: .4rem; min-height: 40px; padding: .45rem .85rem;
        border: 1px solid var(--bgp-line); border-radius: 10px; background: transparent; color: var(--bgp-ink);
        font: inherit; font-size: .86rem; font-weight: 700; cursor: pointer;
    }
    .bg-picker .bgp-reset:hover { border-color: var(--bgp-pine); color: var(--bgp-pine); }
    .bg-picker .bgp-reset:focus-visible { outline: 3px solid var(--bgp-pine); outline-offset: 2px; }
    @media (prefers-reduced-motion: reduce) { .bg-picker * { transition: none !important; } }
</style>
<fieldset class="bg-picker" data-background-fields>
    <legend>Fondo del panel</legend>
    <p class="bgp-help" id="{{ $bgId }}-help">Elige un color y su intensidad. El centro queda claro para facilitar la lectura. En tema oscuro se conserva tu color para cuando vuelvas al tema claro.</p>
    <div class="bgp-swatches" role="radiogroup" aria-label="Color de fondo" aria-describedby="{{ $bgId }}-help">
        <label class="bgp-swatch">
            <input type="radio" name="background" value="" @checked($bgSelected === '' || $bgSelected === null)>
            <span class="bgp-dot bgp-dot--none" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none"><path d="m5 12.5 4.5 4.5L19 7.5" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
            <span class="bgp-name">Predeterminado</span>
        </label>
        @foreach (\App\Services\DashboardPreferences::COLORS as $key => [$label, $color])
            <label class="bgp-swatch">
                <input type="radio" name="background" value="{{ $key }}" data-color="{{ $color }}" @checked($bgSelected === $key)>
                <span class="bgp-dot" style="--swatch: {{ $color }}" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none"><path d="m5 12.5 4.5 4.5L19 7.5" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                <span class="bgp-name">{{ $label }}</span>
            </label>
        @endforeach
    </div>
    <label class="bgp-range">
        <span class="bgp-range-head">Intensidad <output data-background-value>{{ $bgIntensity }} %</output></span>
        <input type="range" name="intensity" min="0" max="100" step="1" value="{{ $bgIntensity }}">
    </label>
    <p class="bgp-preview" data-background-preview aria-hidden="true"><span>Vista previa</span></p>
    <button type="button" class="bgp-reset" data-background-reset>
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4.5 12a7.5 7.5 0 1 0 2.2-5.3M4.5 4.5v4h4" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
        Restablecer fondo
    </button>
</fieldset>
<script>
(() => {
    const fields = document.currentScript.previousElementSibling;
    const radios = [...fields.querySelectorAll('input[name=background]')];
    const intensity = fields.querySelector('input[name=intensity]');
    const value = fields.querySelector('[data-background-value]');
    const preview = fields.querySelector('[data-background-preview]');
    const render = () => {
        const shade = radios.find(radio => radio.checked)?.dataset.color;
        const dark = document.documentElement.dataset.colorMode === 'dark';
        const level = Number(intensity.value);
        value.textContent = level + ' %';
        intensity.disabled = !shade;
        preview.style.background = dark ? '#172522' : shade
            ? `radial-gradient(ellipse at 50% 30%, #fff 12%, color-mix(in srgb, ${shade} ${Math.round(level / 2)}%, #fff) 55%, color-mix(in srgb, ${shade} ${level}%, #fff) 100%)`
            : '#f7f6f0';
        preview.firstElementChild.textContent = dark ? 'Tema oscuro activo · tu color queda guardado' : 'Vista previa';
    };
    fields.addEventListener('input', render);
    fields.addEventListener('change', render);
    document.addEventListener('lumina:color-mode', render);
    fields.querySelector('[data-background-reset]').addEventListener('click', () => {
        radios[0].checked = true;
        intensity.value = '45';
        render();
        radios[0].focus();
    });
    fields.closest('form')?.addEventListener('submit', () => { intensity.disabled = false; });
    render();
})();
</script>
