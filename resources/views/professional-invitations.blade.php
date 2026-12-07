@extends('auth.layout')

@section('title', 'Solicitudes de acompañamiento')

@section('content')
    <main class="security-layout">
        <header>
            <a class="brand" href="{{ route('professional.dashboard') }}">Lúmina · Volver al panel</a>
            <h1>Solicitudes de acompañamiento</h1>
            <p>Al aceptar, solo tendrás los permisos elegidos por el tutor.</p>
            @if (session('success'))
                <p class="status" role="status">{{ session('success') }}</p>
            @endif
        </header>
        <div class="security-grid">
            @forelse ($invitations as $invitation)
                <section class="card">
                    <h2>Solicitud del {{ $invitation->requested_at->format('d/m/Y H:i') }}</h2>
                    <p>Enviada por {{ $invitation->childProfile->user->name }}.</p>
                    <ul>
                        @foreach ($scopeLabels as $scope => $label)
                            @if ($invitation->$scope) <li>{{ $label }}</li> @endif
                        @endforeach
                    </ul>
                    <form method="POST" action="{{ route('professional.invitations.decide', $invitation) }}">
                        @csrf
                        <button name="decision" value="accept" type="submit">Aceptar</button>
                        <button name="decision" value="decline" class="button-secondary" type="submit">Rechazar</button>
                    </form>
                </section>
            @empty
                <p class="card">No tienes solicitudes pendientes.</p>
            @endforelse
        </div>
        @include('partials.family-pagination', ['pages' => $invitations])
    </main>
@endsection
