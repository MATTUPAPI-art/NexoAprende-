@if (\App\Rules\ValidTurnstile::isConfigured())
<div class="turnstile-container" data-security-check>
    <div data-security-widget data-action="{{ $action }}" data-sitekey="{{ config('services.turnstile.site_key') }}"></div>
    <p class="field-help" role="status" data-security-status>Preparando verificación de seguridad…</p>
    <button type="button" class="button button-secondary" data-security-retry hidden>Renovar verificación</button>
    <noscript><p class="field-error">Activa JavaScript para completar la verificación de seguridad.</p></noscript>
    @error('cf-turnstile-response')
        <p class="field-error" role="alert">{{ $message }}</p>
    @enderror
</div>
@else
    <p class="errors" role="alert">La verificación de seguridad no está disponible en este entorno. Contacta con soporte.</p>
@endif
