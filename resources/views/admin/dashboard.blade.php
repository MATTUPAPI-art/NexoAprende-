@extends('auth.layout')

@section('title', 'Administración')

@section('content')
<main class="security-layout">
    <h1>Administración</h1>
    @if (session('success')) <p role="status">{{ session('success') }}</p> @endif
    @foreach ($errors->all() as $message) <p role="alert">{{ $message }}</p> @endforeach
    @unless ($available) <p>El esquema administrativo está pendiente de activación.</p> @endunless
    <section class="card">
        <h2>Cuentas</h2>
        <p>{{ $counts['tutor'] ?? 0 }} familiares · {{ $counts['professional'] ?? 0 }} profesionales · {{ $counts['admin'] ?? 0 }} administradores</p>
        <ul>
            @foreach ($users as $user)
                <li>
                    <p>{{ $user->name }} · {{ $user->email }} · {{ $user->role }} · {{ $user->isSuspended() ? 'Suspendida' : 'Activa' }}</p>
                    @if ($available && !$user->isAdministrator())
                        <form method="POST" action="{{ route('admin.account', $user) }}">
                            @csrf
                            @method('PUT')
                            <button name="decision" value="{{ $user->isSuspended() ? 'restore' : 'suspend' }}" class="button-secondary">{{ $user->isSuspended() ? 'Reactivar cuenta' : 'Suspender cuenta' }}</button>
                        </form>
                        <details>
                            <summary>Cambiar rol de {{ $user->name }}</summary>
                            <form method="POST" action="{{ route('admin.account', $user) }}">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="decision" value="role">
                                <label>Rol <select name="role"><option value="tutor">Tutor</option><option value="professional">Profesional</option></select></label>
                                <label>Especialidad para el alta profesional <input name="specialty" maxlength="100"></label>
                                <label>Matrícula para el alta profesional <input name="license_number" maxlength="80"></label>
                                <button class="button-secondary">Guardar rol</button>
                            </form>
                        </details>
                    @endif
                </li>
            @endforeach
        </ul>
        @include('partials.family-pagination', ['pages' => $users->withQueryString()])
    </section>
    @if ($available)
        <section class="card">
            <h2>Verificación profesional</h2>
            @forelse ($reviews as $profile)
                <p>{{ $profile->public_id }} · {{ $profile->specialty }} · {{ $profile->license_number }}</p>
                <form method="POST" action="{{ route('admin.verify', $profile) }}">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="revision" value="{{ $profile->verificationRevision() }}">
                    <button class="button-secondary" name="decision" value="approve">Aprobar credenciales revisadas</button>
                    <button class="button-secondary" name="decision" value="reject">Rechazar</button>
                </form>
            @empty
                <p>No hay solicitudes pendientes.</p>
            @endforelse
            @include('partials.family-pagination', ['pages' => $reviews->withQueryString()])
        </section>
        <section class="card">
            <h2>Catálogo educativo</h2>
            @foreach ($catalog as $code => $activity)
                <form method="POST" action="{{ route('admin.activity', $code) }}">
                    @csrf
                    @method('PUT')
                    <fieldset>
                        <legend>{{ $activity['name'] }}</legend>
                        <input type="hidden" name="enabled" value="0">
                        <label><input type="checkbox" name="enabled" value="1" @checked((bool) ($settings->get($code)?->enabled ?? true))> Disponible para juego libre y nuevas asignaciones</label>
                        <label>Orientación educativa general <input name="guidance" value="{{ $settings->get($code)?->guidance }}" maxlength="240"></label>
                        <button class="button-secondary">Guardar actividad</button>
                    </fieldset>
                </form>
            @endforeach
        </section>
        <section class="card">
            <h2>Incidencias operativas</h2>
            <form method="POST" action="{{ route('admin.incident.open') }}">
                @csrf
                <label>Categoría <select name="category">
                    @foreach ($categories as $key => $label) <option value="{{ $key }}">{{ $label }}</option> @endforeach
                </select></label>
                <button class="button-secondary">Registrar incidencia</button>
            </form>
            <ul>
                @foreach ($incidents as $incident)
                    <li>{{ $incident->created_at }} · {{ $categories[$incident->category] }} · {{ $incident->state === 'open' ? 'Abierta' : 'Cerrada' }}
                        @if ($incident->state === 'open')
                            <form method="POST" action="{{ route('admin.incident.close', $incident->id) }}">
                                @csrf
                                @method('PUT')
                                <button class="button-secondary">Cerrar incidencia</button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>
            @include('partials.family-pagination', ['pages' => $incidents->withQueryString()])
        </section>
        <section class="card">
            <h2>Auditoría administrativa</h2>
            <ul>
                @forelse ($audit as $event)
                    <li>{{ $event->created_at }} · Cuenta {{ $event->actor_id ?? 'operativa' }} · {{ $event->action }} · {{ $event->subject }}</li>
                @empty
                    <li>Aún no hay operaciones registradas.</li>
                @endforelse
            </ul>
            @include('partials.family-pagination', ['pages' => $audit->withQueryString()])
        </section>
    @endif
    <p><a href="{{ route('account.security') }}">Seguridad de mi cuenta</a></p>
</main>
@endsection
