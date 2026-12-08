@extends('auth.layout')

@section('title', 'Solicitudes de acompañamiento')

@section('content')
<style>
    body.lumina-auth { display: block; padding: 0; min-height: 100vh; background: #F7F6F0; }
    .security-layout { margin: 0 auto; padding: 0 1rem 4rem; }
    .security-layout > header {
        position: sticky; top: 0; z-index: 10;
        background: rgba(247,246,240,.96); border-bottom: 1px solid #D7DED4;
        backdrop-filter: blur(14px); padding: .85rem 0 .95rem; margin-bottom: 1.75rem;
    }
    .security-layout > header h1 { font-size: 1.5rem; margin: .15rem 0 .2rem; letter-spacing: -.03em; }
    .security-layout > header p { margin: 0; color: #53635b; font-size: .88rem; }
    .status { display: block; margin-top: .6rem; padding: 8px 12px; background: #e6f4ef; border-radius: 8px; border: 1px solid #c8dbd4; color: #105446; font-size: .85rem; font-weight: 600; }
    .security-grid { display: grid; grid-template-columns: repeat(auto-fill,minmax(min(100%,22rem),1fr)); gap: 14px; }
    .card { padding: 20px 22px; }
    .card h2 { margin-top: 0; font-size: 1.05rem; }
    .card > p { font-size: .88rem; color: #53635b; margin: 4px 0 8px; }
    .card ul { padding-left: 1.2rem; margin: .4rem 0 .8rem; color: #53635b; font-size: .85rem; }
    .card ul li::marker { color: #176B5B; }
    .card form { display: flex; flex-wrap: wrap; gap: 8px; margin-top: .5rem; }
    .card form button { padding: 9px 18px; border-radius: 9px; font: inherit; font-size: .88rem; font-weight: 700; cursor: pointer; transition: all .15s; }
    .card form button[value=accept] { background: #176B5B; color: #fff; border: none; }
    .card form button[value=accept]:hover { background: #105446; }
    .card form button.button-secondary { background: #fff; border: 1px solid #D7DED4; color: #53635b; }
    .card form button.button-secondary:hover { border-color: #b42318; color: #b42318; background: #fff1f0; }
    .card.empty-state { padding: 2rem; text-align: center; color: #53635b; font-size: .92rem; }
</style>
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
