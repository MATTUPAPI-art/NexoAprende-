@props(['message', 'state' => 'welcome', 'guide' => false, 'accessory' => null, 'outfit' => null, 'profile' => null])

<aside class="card foxy" data-foxy-state="{{ $state }}" data-foxy-accessory="{{ $accessory }}" aria-label="Foxy">
    <p><x-foxy-image size="38" :variant="match ($state) { 'celebration', 'hint' => 'motivated', 'rest' => 'calm', default => 'book' }" :outfit="$outfit" /> <strong>Foxy</strong>
        @if ($accessory === 'distintivo')
            @php $badgeImage = \App\Services\LuminaAssets::path($accessory, 'reward'); @endphp
            @if ($badgeImage)
                <img src="{{ asset($badgeImage) }}" alt="Distintivo equipado" width="24" height="24">
            @else
                <span role="img" aria-label="Distintivo equipado" style="display:inline-block;width:1em;height:1em;border-radius:50%;background:#d99a45;border:2px solid #176b5b"></span>
            @endif
        @endif
    </p>
    <p>{{ $message }}</p>
    @if ($guide)
        <a href="{{ route('foxy.show', $profile ? ['student_profile' => $profile->id] : []) }}">Abrir ayuda de Lúmina</a>
    @endif
</aside>
