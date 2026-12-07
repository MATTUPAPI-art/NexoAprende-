@props(['message', 'state' => 'welcome', 'guide' => false])

<aside class="card foxy" data-foxy-state="{{ $state }}" aria-label="Foxy">
    <p><span aria-hidden="true">🦊</span> <strong>Foxy</strong></p>
    <p>{{ $message }}</p>
    @if ($guide)
        <a href="{{ route('foxy.show') }}">Abrir ayuda de Lúmina</a>
    @endif
</aside>
