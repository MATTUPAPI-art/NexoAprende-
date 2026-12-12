<form method="GET" action="{{ route($professionalSearch ? 'professional.dashboard' : 'dashboard') }}" style="display:flex;gap:.65rem;flex-wrap:wrap;margin-block:1rem">
    <label>Estudiante <input type="search" name="name" maxlength="100" value="{{ $filters['name'] ?? '' }}"></label>
    <label>Edad <input type="number" name="age" min="5" max="18" value="{{ $filters['age'] ?? '' }}"></label>
    @if ($professionalSearch)
        <label>Tutor vinculado <input type="search" name="tutor" maxlength="100" value="{{ $filters['tutor'] ?? '' }}"></label>
    @endif
    <button type="submit">Buscar</button>
    @if (array_filter($filters))
        <a href="{{ route($professionalSearch ? 'professional.dashboard' : 'dashboard') }}">Quitar filtros</a>
    @endif
</form>
