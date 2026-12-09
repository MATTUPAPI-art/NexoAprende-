@extends('auth.layout')

@section('title', 'Consentimiento profesional')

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
    .security-layout > header > p { margin: 0; color: #53635b; font-size: .88rem; }
    .security-grid { display: grid; grid-template-columns: repeat(auto-fill,minmax(min(100%,21rem),1fr)); gap: 14px; }
    .card { padding: 20px 22px; }
    .card h2 { margin-top: 0; font-size: 1.05rem; }
    .card > p { font-size: .88rem; color: #53635b; margin: 2px 0 8px; }
    .verified-label { display: inline-block; padding: 3px 10px; background: #e6f4ef; color: #105446; border-radius: 999px; font-size: .78rem; font-weight: 700; margin: 2px 0 8px; }
    .card ul { padding-left: 1.25rem; margin: .4rem 0 .6rem; color: #53635b; font-size: .85rem; }
    .card fieldset { border: 1px solid #D7DED4; border-radius: 10px; padding: 10px 14px; margin: .6rem 0; }
    .card fieldset legend { font-weight: 700; padding: 0 6px; font-size: .85rem; }
    .card fieldset label,
    .card label.terms { display: flex; align-items: flex-start; gap: 8px; padding: 3px 0; font-size: .85rem; font-weight: 400; cursor: pointer; }
    .card label.terms { background: #e6f4ef; border: 1px solid #c8dbd4; border-radius: 9px; padding: 9px 12px; margin: .6rem 0; }
    .field input[type=text] { width: 100%; padding: 10px 12px; border: 1px solid #D7DED4; border-radius: 10px; font: inherit; font-size: .9rem; color: #25342F; outline: none; }
    .field input[type=text]:focus { border-color: #176B5B; box-shadow: 0 0 0 3px rgba(23,107,91,.12); }
    .field-help { margin: 5px 0 0; color: #53635b; font-size: .8rem; }
    .card button[type=submit]:not(.button-secondary) { margin-top: .4rem; padding: 9px 18px; background: #176B5B; color: #fff; border: none; border-radius: 9px; font: inherit; font-size: .88rem; font-weight: 700; cursor: pointer; transition: background .15s; }
    .card button[type=submit]:not(.button-secondary):hover { background: #105446; }
    .card form > a { display: inline-block; margin-top: .4rem; font-size: .85rem; color: #176B5B; }
    .card .field-help { font-size: .82rem; color: #53635b; margin-top: .5rem; }
    .card .errors ul { margin: 4px 0; padding-left: 1.2rem; font-size: .88rem; }
</style>
    <main class="security-layout">
        @include('partials.consent-guard')
        <header>
            <a class="brand" href="{{ route('dashboard') }}">Lúmina · Volver al panel</a>
            <h1>Consentimiento profesional</h1>
            <p>Perfil de {{ $childProfile->name }}. Cada permiso se concede únicamente para este perfil.</p>
            @if (session('success'))
                <p class="status" role="status">{{ session('success') }}</p>
            @endif
            @if ($errors->any())
                <div class="errors" role="alert"><ul>
                    @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
                </ul></div>
            @endif
        </header>

        @if ($identityAvailable)
            <section class="card">
                <h2>Buscar a un profesional</h2>
                <form method="GET" action="{{ route('child-profiles.professionals', $childProfile) }}">
                    <div class="field">
                        <label for="public_id">Identificador público exacto</label>
                        <input id="public_id" name="public_id" value="{{ $publicId }}" maxlength="24" pattern="[a-fA-F0-9]{24}" required>
                    </div>
                    <button type="submit">Buscar</button>
                </form>
                @if ($publicId && !$professionals->contains('public_id', $publicId))
                    <p role="status">No encontramos un profesional con ese identificador.</p>
                @endif
                @unless ($consentAvailable)
                    <p class="field-help">Las solicitudes nuevas estarán disponibles después de habilitar el consentimiento por permisos.</p>
                @endunless
            </section>
        @endif

        <div class="security-grid">
            @forelse ($professionals as $professional)
                @php
                    $active = in_array($professional->id, $authorizedIds, true);
                    $invitation = $pending->firstWhere('professional_profile_id', $professional->id);
                @endphp
                <section class="card">
                    <h2>{{ $professional->user->name }}</h2>
                    <p>{{ $professional->specialty }} · {{ $professional->verificationLabel() }}</p>
                    @if ($active)
                        <p><a href="{{ route('child-profiles.professionals.presentation', [$childProfile, $professional]) }}">Presentación profesional</a></p>
                    @endif
                    @if ($active || $invitation)
                        <p class="verified-label">{{ $active ? 'Acceso activo' : 'Pendiente de aceptación' }}</p>
                        @if ($active && $professional->pivot->created_at)
                            <p class="field-help">Acceso vigente desde el {{ $professional->pivot->created_at->format('d/m/Y') }}.</p>
                        @endif
                        @if ($consentAvailable)
                            <ul>
                                @foreach ($scopeLabels as $scope => $label)
                                    @if ($invitation?->$scope ?? $professional->pivot->$scope) <li>{{ $label }}</li> @endif
                                @endforeach
                            </ul>
                        @endif
                        @if ($threads->has($professional->id))
                            <p><a href="{{ route('educational-messages.show', $threads[$professional->id]) }}">Abrir conversación</a></p>
                        @elseif ($active && $professional->verified && $professional->pivot->allow_progress && !$childProfile->autonomous_at && \App\Http\Controllers\EducationalMessagingController::available())
                            <form method="POST" action="{{ route('educational-messages.enable', [$childProfile, $professional]) }}">
                                @csrf
                                <label><input name="permission" type="checkbox" value="1" required> Autorizo mensajes educativos privados con este profesional para este perfil.</label>
                                <button type="submit">Habilitar conversación</button>
                            </form>
                            <p><a href="{{ route('educational-messages.index') }}">Ver mis conversaciones</a></p>
                        @endif
                        <form method="POST" action="{{ route('child-profiles.professionals.destroy', [$childProfile, $professional]) }}">
                            @csrf
                            @method('DELETE')
                            <button class="button-secondary" type="submit">{{ $active ? 'Retirar acceso' : 'Cancelar solicitud' }}</button>
                        </form>
                    @elseif ($consentAvailable)
                        <form method="POST" action="{{ route('child-profiles.professionals.store', $childProfile) }}">
                            @csrf
                            <input name="public_id" type="hidden" value="{{ $professional->public_id }}">
                            <fieldset>
                                <legend>Permisos para este perfil</legend>
                                @foreach ($scopeLabels as $scope => $label)
                                    <label><input name="{{ $scope }}" type="checkbox" value="1" @checked(old($scope))> {{ $label }}</label>
                                @endforeach
                            </fieldset>
                            <label class="terms"><input name="consent" type="checkbox" value="1" required>
                                <span>Autorizo los permisos elegidos cuando este profesional acepte la solicitud.</span>
                            </label>
                            <button type="submit">Autorizar y enviar solicitud</button>
                        </form>
                    @endif
                </section>
            @empty
                @if ($pending->isEmpty())
                    <p class="card">Aún no hay profesionales en esta lista.</p>
                @endif
            @endforelse
            @foreach ($pending as $invitation)
                @continue($professionals->contains('id', $invitation->professional_profile_id))
                <section class="card">
                    <h2>{{ $invitation->professionalProfile->user->name }}</h2>
                    <p class="verified-label">Pendiente de aceptación</p>
                    <ul>
                        @foreach ($scopeLabels as $scope => $label)
                            @if ($invitation->$scope) <li>{{ $label }}</li> @endif
                        @endforeach
                    </ul>
                    <form method="POST" action="{{ route('child-profiles.professionals.destroy', [$childProfile, $invitation->professional_profile_id]) }}">
                        @csrf
                        @method('DELETE')
                        <button class="button-secondary" type="submit">Cancelar solicitud</button>
                    </form>
                </section>
            @endforeach
        </div>

        @if ($history)
            <section class="card">
                <h2>Historial de solicitudes y acceso</h2>
                <ul>
                    @forelse ($history as $record)
                        <li>
                            <strong>{{ $record->professionalProfile->user->name }}</strong> · {{ $record->statusLabel() }}
                            @if ($record->requested_at) · Solicitado el {{ $record->requested_at->format('d/m/Y H:i') }} @endif
                            @if ($record->accepted_at) · Aceptado el {{ $record->accepted_at->format('d/m/Y H:i') }} @endif
                            @if ($record->closed_at) · Cerrado el {{ $record->closed_at->format('d/m/Y H:i') }} @endif
                            @if ($record->legacy) · Autorización anterior al historial @endif
                            <ul>
                                @foreach ($scopeLabels as $scope => $label)
                                    @if ($record->$scope) <li>{{ $label }}</li> @endif
                                @endforeach
                            </ul>
                        </li>
                    @empty
                        <li>Aún no hay cambios registrados en el historial.</li>
                    @endforelse
                </ul>
                @include('partials.family-pagination', ['pages' => $history])
            </section>
        @endif
    </main>
@endsection
