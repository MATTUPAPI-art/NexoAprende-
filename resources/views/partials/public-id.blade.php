<div data-public-id-copy>
    <label for="professional-public-id">Identificador público</label>
    <div class="public-id-row">
        <input type="text" id="professional-public-id" value="{{ $professional->public_id }}" readonly spellcheck="false">
        <button class="button button-secondary" type="button" hidden>Copiar ID</button>
    </div>
    <p class="public-id-feedback" role="status" aria-live="polite"></p>
</div>
@vite(['resources/css/professional-profile.css', 'resources/js/professional-id.js'])
