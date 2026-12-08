<script>
(() => {
    const video = document.getElementById({{ \Illuminate\Support\Js::from($videoId) }});
    const button = document.getElementById({{ \Illuminate\Support\Js::from($videoButtonId) }});
    if (!video || !button) return;
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
    let pausedByUser = false;
    const syncControl = () => {
        button.hidden = reduced.matches || Boolean(video.error);
        const label = video.paused ? 'Reproducir video de fondo' : 'Pausar video de fondo';
        button.textContent = video.paused ? '▶' : '⏸';
        button.setAttribute('aria-label', label);
        button.title = label;
    };
    const play = () => video.play().catch(syncControl);
    const syncMotion = () => {
        if (reduced.matches) video.pause();
        else if (!pausedByUser) play();
        syncControl();
    };
    button.addEventListener('click', () => {
        if (reduced.matches) return;
        pausedByUser = !video.paused;
        if (pausedByUser) video.pause();
        else play();
    });
    for (const event of ['play', 'pause', 'error']) video.addEventListener(event, syncControl);
    reduced.addEventListener('change', syncMotion);
    syncMotion();
})();
</script>
