<script>
    (() => {
        const messages = document.querySelector('[data-private-messaging]');
        window.addEventListener('pagehide', () => { messages.hidden = true; });
        window.addEventListener('pageshow', (event) => {
            if (event.persisted) {
                window.location.reload();
            } else {
                messages.hidden = false;
            }
        });
    })();
</script>
