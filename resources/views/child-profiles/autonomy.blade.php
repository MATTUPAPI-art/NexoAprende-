@extends('auth.layout')

@section('title', 'Control del perfil')

@section('content')
<main class="security-layout">
    <h1>Control del perfil a los 18 años</h1>
    <p>Un operador verifica la titularidad y mayoría de edad antes de habilitar el traspaso. Ambas cuentas deben confirmarlo. Los permisos profesionales anteriores se retirarán al completar el cambio.</p>
    @if ($eligible->isNotEmpty())
        <section class="card">
            <h2>Perfiles que pueden solicitar revisión</h2>
            <p>Comparte la referencia con el operador autorizado cuando revise el caso.</p>
            <ul>
                @foreach ($eligible as $profile)
                    <li>{{ $profile->name }} · Referencia {{ $profile->id }}</li>
                @endforeach
            </ul>
        </section>
    @endif
    @if (session('success')) <p role="status">{{ session('success') }}</p> @endif
    @foreach ($errors->all() as $message) <p role="alert">{{ $message }}</p> @endforeach
    @forelse ($transfers as $transfer)
        @php $isTutor = $transfer->requester_id === $user->id; @endphp
        <section class="card">
            <h2>Solicitud {{ $transfer->id }}</h2>
            @if ($isTutor || $transfer->tutor_confirmed_at)
                <form method="POST" action="{{ route('student.autonomy.decide', $transfer->id) }}">
                    @csrf
                    <div class="field">
                        <label for="password-{{ $transfer->id }}">Tu contraseña</label>
                        <input id="password-{{ $transfer->id }}" name="password" type="password" autocomplete="current-password" required>
                    </div>
                    <label><input type="checkbox" name="consent" value="1" required> Confirmo esta decisión.</label>
                    @if ($isTutor)
                        @if (!$transfer->tutor_confirmed_at)
                            <button name="decision" value="confirm" class="button-secondary">Autorizar el traspaso</button>
                        @endif
                        <button name="decision" value="cancel" class="button-secondary">Cancelar solicitud</button>
                    @else
                        <button name="decision" value="accept" class="button-secondary">Aceptar el control de mi perfil</button>
                    @endif
                </form>
            @else
                <p>Pendiente de confirmación de la cuenta tutora.</p>
            @endif
        </section>
    @empty
        <p>No hay solicitudes vigentes.</p>
    @endforelse
    @include('partials.family-pagination', ['pages' => $transfers])
    <p><a href="{{ route('dashboard') }}">Volver al panel de cuenta</a></p>
</main>
@endsection
