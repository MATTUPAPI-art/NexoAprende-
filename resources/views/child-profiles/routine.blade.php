@extends('auth.layout')

@section('title', 'Rutina semanal')

@section('content')
<style>
    body.lumina-auth { display: block; padding: 0; min-height: 100vh; background: #F7F6F0; }
    main.card {
        width: min(560px, calc(100% - 2rem));
        margin: 48px auto; padding: 32px;
        border-radius: 20px;
    }
    main.card .brand {
        display: inline-flex; align-items: center; gap: 5px;
        padding: 7px 12px; border-radius: 9px; border: 1px solid #D7DED4;
        margin-bottom: 20px; font-size: .88rem; color: #25342F;
        text-decoration: none; font-weight: 600;
    }
    main.card .brand:hover { border-color: #176B5B; color: #176B5B; background: #e6f4ef; }
    main.card h1 { font-size: 1.75rem; margin: 0 0 6px; letter-spacing: -.03em; color: #25342F; }
    main.card > p { margin: 0 0 1.25rem; color: #53635b; font-size: .9rem; line-height: 1.55; }
    .status { padding: 10px 14px; background: #e6f4ef; border-radius: 9px; border: 1px solid #c8dbd4; color: #105446; font-size: .88rem; font-weight: 600; margin-bottom: 1rem; }
    .errors { background: #fff1f0; border: 1px solid #f2b8b5; border-radius: 9px; padding: 10px 14px; color: #b42318; font-size: .88rem; margin-bottom: 1rem; }
    .errors ul { margin: 0; padding-left: 1.2rem; }
    .field { margin-bottom: 18px; }
    .field label { display: block; margin-bottom: 6px; font-weight: 700; font-size: .9rem; color: #25342F; }
    .field select, .field input[type=number] { width: 100%; padding: 10px 12px; border: 1px solid #D7DED4; border-radius: 10px; font: inherit; font-size: .92rem; color: #25342F; background: #fff; outline: none; }
    .field select:focus, .field input[type=number]:focus { border-color: #176B5B; box-shadow: 0 0 0 3px rgba(23,107,91,.12); }
    main.card form > button[type=submit] { padding: 11px 22px; background: #176B5B; color: #fff; border: none; border-radius: 10px; font: inherit; font-size: .92rem; font-weight: 700; cursor: pointer; transition: background .15s; }
    main.card form > button[type=submit]:hover { background: #105446; }
    .form-cancel { margin-top: .75rem; }
    .button-secondary { display: inline-flex; padding: 9px 18px; background: #fff; border: 1px solid #D7DED4; border-radius: 10px; font: inherit; font-size: .88rem; font-weight: 600; color: #53635b; cursor: pointer; transition: all .15s; }
    .button-secondary:hover { border-color: #176B5B; color: #176B5B; background: #e6f4ef; }
</style>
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
