<section class="sp-card sp-card--rewards" id="recompensas" aria-labelledby="student-rewards-title">
    <style>
        #recompensas input[name="reward"]:focus-visible + div { outline: 2px solid var(--pine); outline-offset: 2px; }
        #recompensas .sr-reward-option { background: #fafaf8; }
        #recompensas .sr-reward-option--equipped { background: var(--accent-soft); }
        #recompensas .sr-reward-status { color: var(--pine-dark); font-weight: 700; }
        :is([data-student-theme="night"], [data-color-mode="dark"] [data-student-theme="system"]) #recompensas .sr-reward-option { background: #172522; }
        :is([data-student-theme="night"], [data-color-mode="dark"] [data-student-theme="system"]) #recompensas .sr-reward-status { color: #9bd7c2; }
    </style>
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
                @foreach (\App\Services\LearningRewards::THEMES as $key => $label)
                    <option value="{{ $key }}" @selected($rewards['theme'] === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="sp-field">
            <label>Recompensas disponibles</label>
            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(80px,1fr));gap:.6rem;margin-top:.4rem">
                <label style="cursor:pointer">
                    <input type="radio" name="reward" value="" checked style="position:absolute;opacity:0;width:0;height:0">
                    <div class="sr-reward-option" style="border:2px solid var(--border);border-radius:.75rem;padding:.5rem;text-align:center;font-size:.7rem;color:var(--muted)">
                        <span style="font-size:1.5rem;display:block;margin-bottom:.25rem">×</span>Solo modo de color
                    </div>
                </label>
                @if (isset($rewards['equipped']['foxy_outfit']))
                    <label style="cursor:pointer">
                        <input type="radio" name="reward" value="{{ \App\Services\LearningRewards::REMOVE_OUTFIT }}" style="position:absolute;opacity:0;width:0;height:0">
                        <div class="sr-reward-option" style="border:2px solid var(--border);border-radius:.75rem;padding:.5rem;text-align:center;font-size:.7rem;color:var(--muted)">
                            Quitar vestuario de Foxy
                        </div>
                    </label>
                @endif
                @foreach (\App\Services\LearningRewards::REWARDS as $key => [$category, $label, $cost])
                    @php
                        $unlocked = in_array($key, $rewards['unlocks'], true);
                        $equipped = ($rewards['equipped'][$category] ?? null) === $key;
                        $available = $unlocked || $rewards['balance'] >= $cost;
                        $rewardImg = \App\Services\LuminaAssets::path($key, 'full');
                    @endphp
                    <label style="cursor:{{ $available ? 'pointer' : 'not-allowed' }};opacity:{{ $available ? '1' : '.5' }}">
                        <input type="radio" name="reward" value="{{ $key }}" @disabled(!$available) style="position:absolute;opacity:0;width:0;height:0">
                        <div @class(['sr-reward-option', 'sr-reward-option--equipped' => $equipped]) style="border:2px solid {{ $equipped ? 'var(--accent)' : 'var(--border)' }};border-radius:.75rem;padding:.4rem;text-align:center;font-size:.65rem;transition:border-color .15s">
                            @if ($rewardImg)
                                <img src="{{ asset($rewardImg) }}" alt="{{ $label }}" width="52" height="52" style="object-fit:contain;display:block;margin:0 auto .25rem;border-radius:.4rem">
                            @else
                                <span style="font-size:1.5rem;display:block;margin-bottom:.25rem">🎁</span>
                            @endif
                            <span style="color:var(--ink);font-weight:600;display:block">{{ $label }}</span>
                            @if (!$unlocked)
                                <span class="sr-reward-status">{{ $available ? 'Canjear · ' : '' }}{{ $cost }} pts</span>
                            @elseif ($equipped)
                                <span class="sr-reward-status">{{ $category === 'foxy_outfit' ? 'Equipado' : 'Equipada · quitar' }}</span>
                            @else
                                <span style="color:var(--muted)">Equipar</span>
                            @endif
                        </div>
                    </label>
                @endforeach
            </div>
        </div>
        <button class="sp-btn sp-btn--secondary" type="submit">Guardar personalización</button>
    </form>
</section>
