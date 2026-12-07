@extends('auth.layout')

@section('title', 'Juegos educativos')

@section('content')
<main class="security-layout">
    <h1>Juegos educativos</h1>
    <p>Completa los niveles en orden para desbloquear el siguiente. Puedes repetir, usar pistas y jugar a tu ritmo.</p>
    <nav aria-label="Áreas educativas">
        @foreach ($games as $code => $game)
            <a class="button-secondary" href="#{{ $code }}">{{ $game['area'] }}</a>
        @endforeach
    </nav>
    <div class="security-grid">
        @foreach ($games as $code => $game)
            @php($available = $next[$code] ?? 1)
            @php($enabled = (bool) ($settings->get($code)?->enabled ?? true))
            <section class="card" id="{{ $code }}">
                <h2>{{ $game['area'] }}</h2>
                @if ($settings->get($code)?->guidance)
                    <p>{{ $settings->get($code)->guidance }}</p>
                @endif
                @unless ($enabled)
                    <p>Juego libre en pausa. Las tareas asignadas siguen disponibles.</p>
                @endunless
                <p>{{ count($completed[$code] ?? []) }} de 50 niveles completados.</p>
                <ol class="level-map" aria-label="Mapa de niveles de {{ $game['area'] }}">
                    @for ($level = 1; $level <= \App\Services\EducationalLevels::MAX_LEVEL; $level++)
                        @php($done = in_array($level, $completed[$code] ?? []))
                        @php($status = $done ? 'Completado' : ($enabled && $level === $available ? 'Disponible' : 'Bloqueado'))
                        <li data-level="{{ $level }}" data-level-state="{{ $status }}">
                            <span>Nivel {{ $level }} · {{ $status }}</span>
                            <small>{{ \App\Services\EducationalLevels::mode($code, $level) }}</small>
                            @if ($enabled && ($done || $level === $available))
                                <form method="POST" action="{{ route('student.games.start', $profile) }}">
                                    @csrf
                                    <input type="hidden" name="game" value="{{ $code }}">
                                    <input type="hidden" name="level" value="{{ $level }}">
                                    <button class="button-secondary" aria-label="{{ $done ? 'Repetir' : 'Jugar' }} nivel {{ $level }} de {{ $game['area'] }}">{{ $done ? 'Repetir' : 'Jugar' }}</button>
                                </form>
                            @endif
                        </li>
                    @endfor
                </ol>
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
