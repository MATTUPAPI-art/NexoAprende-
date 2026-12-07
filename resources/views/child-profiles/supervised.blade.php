@extends('auth.layout')

@section('title', 'Panel del estudiante')

@section('content')
    @php
        $stage = $profile ? \App\Services\StudentExperience::STAGES[$profile->ageGroup()] : null;
        $display = $profile?->student_display ?? 'default';
        $avatars = \App\Services\StudentExperience::AVATARS;
    @endphp
    <main class="security-layout student-panel student-panel--{{ $display }}" data-stage="{{ $profile?->ageGroup() }}">
        <header>
            <span class="brand">Lúmina</span>
            <h1>{{ $stage[0] ?? 'Panel del estudiante' }}</h1>
            @if ($profile)
                <p>{{ $avatars[$profile->student_avatar] ?? '' }} {{ $profile->name }} · {{ $supervised ? 'Modo supervisado' : 'Perfil propio' }}</p>
                <p>{{ $stage[1] }}</p>
            @else
                <p>El perfil seleccionado ya no está disponible.</p>
            @endif
        </header>
        <div class="security-grid">
            @if ($profile)
                <x-foxy :message="\App\Services\FoxyGuide::WELCOME[$profile->ageGroup()]" :guide="!$supervised" />
                <section class="card">
                    <h2>Actividades y tareas</h2>
                    <ul>
                        @if (\App\Models\EducationalGameAttempt::available())
                            <li><a href="{{ route('student.games.index', $profile) }}">Juegos por niveles</a></li>
                            @foreach ($catalog as $code => $activity)
                                <li><a href="{{ route('student.games.index', $profile) }}#{{ $code }}">{{ $activity['area'] }}</a></li>
                            @endforeach
                        @else
                            <li><a href="{{ route('child-profiles.activities.attention', $profile) }}">Atención</a></li>
                            <li><a href="{{ route('child-profiles.activities.memory', $profile) }}">Memoria</a></li>
                            <li><a href="{{ route('child-profiles.activities.reading', $profile) }}">Lectura</a></li>
                        @endif
                        @if ($activitiesAvailable)
                            <li><a href="{{ route('activity-assignments.index', $profile) }}">Actividades asignadas ({{ $pendingActivities }} pendientes)</a></li>
                        @endif
                        @if ($questionnairesAvailable)
                            <li><a href="{{ route('assigned-questionnaires.index', $profile) }}">Cuestionarios asignados ({{ $pendingQuestionnaires }} pendientes)</a></li>
                        @endif
                    </ul>
                    @if (\App\Models\EducationalGameAttempt::available())
                        <details>
                            <summary>Prácticas clásicas</summary>
                            <p>Estas actividades también guardan resultados. El avance por niveles se consigue en los mapas.</p>
                            <ul>
                                @foreach ($catalog as $activity)
                                    <li><a href="{{ route($activity['route'], $profile) }}">{{ $activity['name'] }}</a></li>
                                @endforeach
                            </ul>
                        </details>
                    @endif
                </section>
                <section class="card">
                    <h2>Objetivos y logros</h2>
                    <p>{{ (int) $completed->total }} actividades completadas.</p>
                    @if ($profile->routine_weekly_target)
                        <p>Rutina de {{ $catalog[$profile->routine_activity]['name'] ?? $profile->routine_activity }}: {{ $weekly }} de {{ $profile->routine_weekly_target }} sesiones esta semana.</p>
                    @else
                        <p>Todavía no hay una rutina semanal.</p>
                    @endif
                    @forelse ($achievements as $label => $earned)
                        <p>{{ $label }}</p>
                    @empty
                        <p>Completa una actividad para conseguir tu primer logro.</p>
                    @endforelse
                </section>
                <section class="card">
                    <h2>Mi recorrido</h2>
                    <p><a href="{{ route('child-profiles.progress', $profile) }}">Consultar seguimiento y filtros</a></p>
                    <ul>
                        @forelse ($history as $result)
                            <li>{{ $result->created_at?->format('d/m/Y') }} · {{ $catalog[$result->activity_code]['name'] ?? $result->activity_code }} · {{ $result->correct_answers }} aciertos · {{ $result->completed ? 'Completada' : 'Intento' }}</li>
                        @empty
                            <li>Todavía no hay actividades registradas.</li>
                        @endforelse
                    </ul>
                    @include('partials.family-pagination', ['pages' => $history])
                </section>
                @if ($preferencesAvailable)
                    <section class="card">
                        <h2>Personalización</h2>
                        @if (session('success')) <p role="status">{{ session('success') }}</p> @endif
                        <form method="POST" action="{{ $supervised ? route('student.preferences') : route('student.own.preferences', $profile) }}">
                            @csrf
                            @method('PUT')
                            <div class="field">
                                <label for="student-avatar">Avatar</label>
                                <select id="student-avatar" name="student_avatar" required>
                                    @foreach ($avatars as $key => $label)
                                        <option value="{{ $key }}" @selected(old('student_avatar', $profile->student_avatar) === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('student_avatar') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                            </div>
                            <div class="field">
                                <label for="student-display">Presentación</label>
                                <select id="student-display" name="student_display" required>
                                    @foreach (\App\Services\StudentExperience::DISPLAYS as $key => $label)
                                        <option value="{{ $key }}" @selected(old('student_display', $display) === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('student_display') <p class="field-error" role="alert">{{ $message }}</p> @enderror
                            </div>
                            <button class="button-secondary">Guardar preferencias</button>
                        </form>
                    </section>
                @endif
            @endif
            @if ($supervised)
            <section class="card">
                <h2>Volver al panel familiar</h2>
                <p>Esta acción requiere la contraseña del tutor.</p>
                <form method="POST" action="{{ route('student.leave') }}">
                    @csrf
                    <div class="field">
                        <label for="tutor-password">Contraseña del tutor</label>
                        <input id="tutor-password" name="password" type="password" autocomplete="current-password" required
                               @error('password') aria-invalid="true" aria-describedby="leave-error" @enderror>
                        @error('password') <p class="field-error" id="leave-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit" class="button-secondary">Volver al panel familiar</button>
                </form>
            </section>
            @elseif ($profile)
                <section class="card">
                    <h2>Mi cuenta y permisos</h2>
                    <p><a href="{{ route('child-profiles.professionals', $profile) }}">Gestionar mis consentimientos</a></p>
                    <p><a href="{{ route('child-profiles.routine', $profile) }}">Organizar mi rutina</a></p>
                    <p><a href="{{ route('dashboard') }}">Volver al panel de cuenta</a></p>
                </section>
            @endif
        </div>
    </main>
@endsection
