@extends('auth.layout')
@section('title', 'Administrar niveles')
@section('content')
<main class="security-layout">
    <h1>Administrar niveles educativos</h1>
    <p><a href="{{ route('admin.dashboard') }}">Volver a Administración</a></p>
    <p>Guardar requiere una confirmación reciente. <a href="{{ route('password.confirm') }}">Confirmar contraseña</a></p>
    @if (session('success'))<p role="status">{{ session('success') }}</p>@endif
    @foreach ($errors->all() as $error)<p role="alert">{{ $error }}</p>@endforeach
    <form class="card" action="{{ route('admin.levels') }}" method="GET">
        <div class="field"><label for="game">Área</label><select id="game" name="game">
            @foreach (\App\Services\ActivityCatalog::ITEMS as $value => $item)
                <option value="{{ $value }}" @selected(($key['game'] ?? null) === $value)>{{ $item['area'] }}</option>
            @endforeach
        </select></div>
        <div class="field"><label for="stage">Etapa</label><select id="stage" name="stage">
            @foreach (\App\Services\StudentExperience::STAGES as $value => $label)
                <option value="{{ $value }}" @selected(($key['stage'] ?? null) === $value)>{{ $label[0] }}</option>
            @endforeach
        </select></div>
        <div class="field"><label for="level">Nivel</label><input id="level" name="level" type="number" min="1" max="50" required value="{{ $key['level'] ?? 1 }}"></div>
        <button class="button-secondary">Abrir configuración</button>
    </form>
    @if (isset($key['game'], $key['stage'], $key['level']))
        <form class="card" method="POST" action="{{ route('admin.levels.save') }}" data-level-editor>@csrf
            <h2>Nivel {{ $key['level'] }} · {{ \App\Services\EducationalLevels::mode($key['game'], (int) $key['level']) }}</h2>
            <p>{{ $revision ? 'Revisión vigente #'.$revision->id : 'Configuración base' }}. Una revisión nueva se aplica a futuros intentos.</p>
            @foreach ($key as $name => $value)<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endforeach
            <input type="hidden" name="revision" value="{{ $revision?->id ?? 0 }}">
            <div class="field"><label for="enabled">Disponibilidad</label><select id="enabled" name="enabled">
                <option value="1" @selected((bool) old('enabled', $revision?->enabled ?? true))>Disponible</option>
                <option value="0" @selected(!(bool) old('enabled', $revision?->enabled ?? true))>En pausa</option>
            </select></div>
            <div class="field"><label for="instructions">Instrucciones para el estudiante</label><textarea id="instructions" name="instructions" maxlength="500">{{ old('instructions', $revision?->instructions) }}</textarea></div>
            <p>Los dos primeros controles se usan para generar tarjetas si no se carga contenido personalizado.</p>
            <div class="field"><label for="questions">Cantidad de tarjetas generadas</label><input id="questions" name="questions" type="number" min="4" max="12" required value="{{ old('questions', $revision?->questions ?? $defaults['questions']) }}"></div>
            <div class="field"><label for="options">Opciones por tarjeta (según el ejercicio)</label><input id="options" name="options" type="number" min="3" max="8" required value="{{ old('options', $revision?->options ?? $defaults['options']) }}"></div>
            <div class="field"><label for="passing">Porcentaje de aciertos para avanzar</label><input id="passing" name="passing" type="number" min="50" max="100" required value="{{ old('passing', $revision?->passing ?? 75) }}"></div>
            <div hidden data-card-controls>
                <label><input type="checkbox" data-custom-cards> Usar tarjetas propias</label>
                <div data-card-list hidden></div>
                <button class="button-secondary" type="button" data-add-card hidden>Agregar tarjeta</button>
            </div>
            <details open data-json-editor>
                <summary>Edición avanzada del contenido</summary>
                <div class="field"><label for="content">Contenido personalizado (JSON opcional)</label><textarea id="content" name="content" rows="10" maxlength="18000" aria-describedby="content-guide">{{ old('content', $revision?->cards ? json_encode($revision->cards, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : '') }}</textarea></div>
                <p id="content-guide">Incluye entre 4 y 12 tarjetas. <code>prompt</code> es la consigna; <code>options</code>, las opciones; <code>answer</code>, su índice empezando en 0; <code>hint</code> y <code>preview</code> son opcionales.</p>
            </details>
            <button class="button-primary">Guardar nueva revisión</button>
        </form>
        @if ($history->isNotEmpty())
            <section class="card"><h2>Revisiones anteriores</h2><ul>
                @foreach ($history as $item)<li>#{{ $item->id }} · {{ $item->created_at->format('d/m/Y H:i') }} · {{ $item->enabled ? 'Disponible' : 'En pausa' }} · {{ $item->passing }} % para avanzar</li>@endforeach
            </ul></section>
        @endif
    @endif
</main>
@if (isset($key['game'], $key['stage'], $key['level']))
<script>
(() => {
    const form = document.querySelector('[data-level-editor]');
    const raw = form.querySelector('#content');
    const controls = form.querySelector('[data-card-controls]');
    const mode = controls.querySelector('[data-custom-cards]');
    const list = controls.querySelector('[data-card-list]');
    const addButton = controls.querySelector('[data-add-card]');
    const advanced = form.querySelector('[data-json-editor]');
    let previous;
    try { previous = raw.value.trim() ? JSON.parse(raw.value) : []; } catch { return; }
    if (!Array.isArray(previous) || previous.some(card => !card || !Array.isArray(card.options))) return;
    controls.hidden = false;
    advanced.hidden = true;

    function add(card = {}) {
        const group = document.createElement('fieldset');
        group.innerHTML = '<legend>Tarjeta</legend><label>Consigna <textarea data-prompt maxlength="500" required></textarea></label>'
            + '<label>Opciones, una por línea <textarea data-options required></textarea></label>'
            + '<label>Número de la opción correcta, empezando en 1 <input data-answer type="number" min="1" max="8" required></label>'
            + '<label>Pista <input data-hint maxlength="240"></label><label>Vista previa (Memoria) <input data-preview maxlength="300"></label>'
            + '<button type="button" data-remove>Retirar tarjeta</button>';
        group.querySelector('[data-prompt]').value = card.prompt ?? '';
        group.querySelector('[data-options]').value = card.options?.join('\n') ?? '';
        group.querySelector('[data-answer]').value = (card.answer ?? 0) + 1;
        group.querySelector('[data-hint]').value = card.hint ?? '';
        group.querySelector('[data-preview]').value = card.preview ?? '';
        group.querySelector('[data-remove]').addEventListener('click', () => {
            if (list.children.length > 4) group.remove();
            sync();
        });
        list.append(group);
    }

    function sync() {
        list.hidden = !mode.checked;
        addButton.hidden = !mode.checked;
        addButton.disabled = list.children.length >= 12;
        [...list.children].forEach((group, index) => {
            group.querySelector('legend').textContent = `Tarjeta ${index + 1}`;
            group.querySelectorAll('textarea,input').forEach(input => input.disabled = !mode.checked);
            group.querySelector('[data-remove]').disabled = list.children.length <= 4;
        });
    }

    previous.forEach(add);
    for (let index = list.children.length; index < 4; index++) add();
    mode.checked = previous.length > 0;
    mode.addEventListener('change', sync);
    addButton.addEventListener('click', () => { add(); sync(); });
    form.addEventListener('submit', () => {
        raw.value = mode.checked ? JSON.stringify([...list.children].map(group => ({
            prompt: group.querySelector('[data-prompt]').value,
            options: group.querySelector('[data-options]').value.split(/\r?\n/).map(line => line.trim()).filter(Boolean),
            answer: Number(group.querySelector('[data-answer]').value) - 1,
            hint: group.querySelector('[data-hint]').value || null,
            preview: group.querySelector('[data-preview]').value || null,
        }))) : '';
    });
    sync();
})();
</script>
@endif
@endsection
