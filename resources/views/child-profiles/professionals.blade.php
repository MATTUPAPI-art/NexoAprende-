@extends('auth.layout')

@section('title', 'Consentimiento profesional')

@section('content')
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
                        @if ($active && $professional->verified && $professional->pivot->allow_progress && !$childProfile->autonomous_at && \App\Http\Controllers\EducationalMessagingController::available())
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
