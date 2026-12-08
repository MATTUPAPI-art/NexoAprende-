<section class="sp-card sp-card--rewards" id="recompensas" aria-labelledby="student-rewards-title">
    <h2 id="student-rewards-title">Puntos y recompensas</h2>

    <div class="sr-stats">
        <div class="sr-stat">
            <span class="sr-stat-value">{{ $rewards['balance'] }}</span>
            <span class="sr-stat-label">disponibles</span>
        </div>
        <div class="sr-stat">
            <span class="sr-stat-value">{{ $rewards['earned'] }}</span>
            <span class="sr-stat-label">ganados</span>
        </div>
        <div class="sr-stat sr-stat--streak">
            <span class="sr-stat-value">{{ $rewards['streak'] }}</span>
            <span class="sr-stat-label">días de racha</span>
        </div>
        @if (count($rewards['unlocks']) > 0)
        <div class="sr-stat">
            <span class="sr-stat-value">{{ count($rewards['unlocks']) }}</span>
            <span class="sr-stat-label">desbloqueadas</span>
        </div>
        @endif
    </div>

    @error('reward')<p role="alert" class="sp-error">{{ $message }}</p>@enderror

    <form method="POST" action="{{ $supervised ? route('student.rewards') : route('student.own.rewards', $profile) }}" class="sr-form">
        @csrf
        @method('PUT')
        <div class="sp-field">
            <label for="student-theme">Modo de color</label>
            <select id="student-theme" name="theme">
                @foreach (['system' => 'Del dispositivo', 'day' => 'Día', 'night' => 'Noche'] as $key => $label)
                    <option value="{{ $key }}" @selected($rewards['theme'] === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="sp-field">
            <label for="student-reward">Personaliza tu perfil</label>
            <select id="student-reward" name="reward">
                <option value="">Solo guardar modo de color</option>
                @foreach (\App\Services\LearningRewards::REWARDS as $key => [$category, $label, $cost])
                    <option value="{{ $key }}">
                        {{ $label }} · {{ ($rewards['equipped'][$category] ?? null) === $key ? 'Quitar' : (in_array($key, $rewards['unlocks'], true) ? 'Equipar' : $cost.' puntos') }}
                    </option>
                @endforeach
            </select>
        </div>
        <button class="sp-btn sp-btn--secondary" type="submit">Guardar personalización</button>
    </form>
</section>
