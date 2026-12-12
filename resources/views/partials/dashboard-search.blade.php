@php
    $searchRoute = route($professionalSearch ? 'professional.dashboard' : 'dashboard');
    $searchActive = (bool) array_filter($filters ?? []);
@endphp
<style>
    .dash-search {
        --ds-ink: #25342f; --ds-muted: #53635b; --ds-line: #d7ded4; --ds-field: #ffffff; --ds-pine: #176b5b; --ds-pine-dark: #105446; --ds-soft: #e6f4ef;
        display: flex; flex-wrap: wrap; align-items: flex-end; gap: .6rem; margin: 0 0 1.2rem; padding: .7rem;
        border: 1px solid var(--ds-line); border-radius: 16px; background: color-mix(in srgb, var(--ds-soft) 45%, transparent);
    }
    [data-color-mode="dark"] .dash-search { --ds-ink: #eef6f2; --ds-muted: #a8c5ba; --ds-line: #34524a; --ds-field: #172522; --ds-pine: #2a9d84; --ds-pine-dark: #1e7a66; --ds-soft: #1a3a32; }
    .dash-search label { display: grid; gap: .3rem; color: var(--ds-muted); font-size: .76rem; font-weight: 800; letter-spacing: .02em; }
    .dash-search .ds-field {
        position: relative; display: flex; align-items: center;
    }
    .dash-search .ds-field svg { position: absolute; inset-inline-start: .75rem; color: var(--ds-muted); pointer-events: none; }
    .dash-search input {
        width: 100%; min-height: 44px; padding: .55rem .8rem; border: 1px solid var(--ds-line); border-radius: 12px;
        background: var(--ds-field); color: var(--ds-ink); font: inherit; font-size: .93rem; font-weight: 600;
        transition: border-color .18s ease, box-shadow .18s ease;
    }
    .dash-search .ds-field svg + input { padding-inline-start: 2.4rem; }
    .dash-search input:focus { outline: none; border-color: var(--ds-pine); box-shadow: 0 0 0 4px color-mix(in srgb, var(--ds-pine) 22%, transparent); }
    .dash-search .ds-name { flex: 2 1 14rem; }
    .dash-search .ds-tutor { flex: 2 1 12rem; }
    .dash-search .ds-age { flex: 0 1 6.5rem; }
    .dash-search .ds-actions { display: flex; gap: .45rem; align-items: center; }
    .dash-search button, .dash-search .ds-clear {
        display: inline-flex; align-items: center; justify-content: center; gap: .35rem; min-height: 44px; padding: .55rem 1rem;
        border-radius: 12px; font: inherit; font-size: .9rem; font-weight: 800; cursor: pointer; text-decoration: none;
        transition: background .18s ease, transform .18s ease, border-color .18s ease;
    }
    .dash-search button { border: 0; background: var(--ds-pine-dark); color: #fff; }
    .dash-search button:hover { background: #0c4337; transform: translateY(-1px); }
    .dash-search .ds-clear { border: 1px solid var(--ds-line); background: transparent; color: var(--ds-ink); }
    .dash-search .ds-clear:hover { border-color: var(--ds-pine); }
    .dash-search :is(button, .ds-clear):focus-visible { outline: 3px solid var(--ds-pine); outline-offset: 2px; }
    @media (max-width: 520px) {
        .dash-search .ds-actions { flex: 1 1 8rem; }
        .dash-search .ds-actions > * { flex: 1; padding-inline: .7rem; }
    }
    @media (prefers-reduced-motion: reduce) { .dash-search * { transition: none !important; } }
</style>
<form class="dash-search" method="GET" action="{{ $searchRoute }}" role="search" aria-label="Buscar estudiantes">
    <label class="ds-name">Estudiante
        <span class="ds-field">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="11" cy="11" r="6.5" stroke="currentColor" stroke-width="2"/><path d="m16 16 4 4" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
            <input type="search" name="name" maxlength="100" value="{{ $filters['name'] ?? '' }}" placeholder="Nombre" autocomplete="off">
        </span>
    </label>
    @if ($professionalSearch)
        <label class="ds-tutor">Tutor vinculado
            <span class="ds-field">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="8.5" r="3.8" stroke="currentColor" stroke-width="2"/><path d="M4.5 20a7.5 7.5 0 0 1 15 0" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                <input type="search" name="tutor" maxlength="100" value="{{ $filters['tutor'] ?? '' }}" placeholder="Nombre del tutor" autocomplete="off">
            </span>
        </label>
    @endif
    <label class="ds-age">Edad
        <input type="number" name="age" min="5" max="18" inputmode="numeric" value="{{ $filters['age'] ?? '' }}" placeholder="5–18">
    </label>
    <span class="ds-actions">
        <button type="submit">Buscar</button>
        @if ($searchActive)
            <a class="ds-clear" href="{{ $searchRoute }}">Quitar filtros</a>
        @endif
    </span>
</form>
