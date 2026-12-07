@extends('auth.layout')

@section('title', 'Juegos educativos')

@section('content')
<main class="security-layout">
    <h1>Juegos educativos</h1>
    <p>Elige un nivel disponible. Puedes repetir, usar pistas y hacer pausas. La velocidad no decide tu avance.</p>
    <div class="security-grid">
        @foreach ($games as $code => $game)
            @php($unlocked = min(50, ($highest[$code] ?? 0) + 1))
            <section class="card">
                <h2>{{ $game['area'] }}</h2>
                @if ($settings->get($code)?->guidance)
                    <p>{{ $settings->get($code)->guidance }}</p>
                @endif
                @if ((bool) ($settings->get($code)?->enabled ?? true))
                <p>Disponible hasta el nivel {{ $unlocked }} de 50.</p>
                <form method="POST" action="{{ route('student.games.start', $profile) }}">
                    @csrf
                    <input type="hidden" name="game" value="{{ $code }}">
                    <div class="field">
                        <label for="level-{{ $code }}">Selecciona un nivel</label>
                        <select id="level-{{ $code }}" name="level">
                            @for ($level = 1; $level <= $unlocked; $level++)
                                <option value="{{ $level }}" @selected($level === $unlocked)>{{ $level }}</option>
                            @endfor
                        </select>
                    </div>
                    <button class="button-primary">Empezar</button>
                </form>
                @else
                    <p>Juego libre en pausa. Las tareas asignadas siguen disponibles.</p>
                @endif
            </section>
        @endforeach
    </div>
    <section class="card">
        <h2>Intentos anteriores</h2>
        <ul>
            @forelse ($progress as $result)
                <li>{{ $games[$result->activity_code]['area'] }} · Nivel {{ $result->level }} · {{ $result->correct_answers }} aciertos, {{ $result->errors }} errores, {{ $result->hints_used }} ayudas</li>
            @empty
                <li>Aún no hay intentos registrados.</li>
            @endforelse
        </ul>
        @include('partials.family-pagination', ['pages' => $progress])
    </section>
    <p><a href="{{ $profile->autonomous_at ? route('student.own', $profile) : route('dashboard') }}">Volver al panel</a></p>
</main>
@endsection
