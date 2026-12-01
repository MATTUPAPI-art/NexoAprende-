@if ($state = request()->attributes->get('consentState'))
    <span hidden data-consent-state="{{ $state }}" data-consent-url="{{ route('private-consent.state') }}"></span>
    @vite('resources/js/private-panel.js')
@endif
