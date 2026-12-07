@extends('auth.layout')

@section('title', 'Rutina semanal')

@section('content')
    <main class="card">
        <a class="brand" href="{{ route('dashboard') }}">Lúmina · Volver al panel</a>
        <h1>Rutina semanal</h1>
        <p>Elige una actividad y una meta flexible para {{ $profile->name }}. Puedes ajustarla al ritmo del perfil.</p>
        @if ($profile->routine_activity)
            <p class="status">{{ $completed }} de {{ $profile->routine_weekly_target }} sesiones completadas esta semana.</p>
        @endif
        @if (session('success'))
            <p class="status" role="status">{{ session('success') }}</p>
        @endif
        @if ($errors->any())
            <div class="errors" role="alert"><ul>
                @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
            </ul></div>
        @endif
        <form method="POST" action="{{ route('child-profiles.routine.update', $profile) }}">
            @csrf
            @method('PUT')
            <input type="hidden" name="action" value="save">
            <div class="field">
                <label for="routine-activity">Actividad</label>
                <select id="routine-activity" name="activity" required>
                    @foreach ($catalog as $code => $activity)
                        <option value="{{ $code }}" @selected(old('activity', $profile->routine_activity) === $code)>{{ $activity['name'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="routine-target">Sesiones por semana (1–7)</label>
                <input id="routine-target" name="weekly_target" type="number" min="1" max="7" value="{{ old('weekly_target', $profile->routine_weekly_target ?? 2) }}" required>
            </div>
            <button type="submit">Guardar rutina</button>
        </form>
        @if ($profile->routine_activity)
            <form method="POST" action="{{ route('child-profiles.routine.update', $profile) }}" class="form-cancel">
                @csrf
                @method('PUT')
                <input type="hidden" name="action" value="clear">
                <button class="button-secondary" type="submit">Quitar rutina</button>
            </form>
        @endif
    </main>
@endsection
