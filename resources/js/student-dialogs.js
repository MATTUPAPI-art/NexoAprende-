const panel = document.querySelector('[data-student-panel]');
const historyId = 'sp-history-modal';

if (panel && !panel.hasAttribute('data-dialogs-managed')) {
    panel.setAttribute('data-dialogs-managed', '');
    const dialogs = [...panel.querySelectorAll('dialog[data-student-dialog]')];
    const find = id => dialogs.find(dialog => dialog.id === id);
    const opener = id => panel.querySelector(`[data-open-modal="${id}"]`);
    let lastOpened;

    function closeOthers(keep) {
        for (const dialog of dialogs) {
            if (dialog !== keep && dialog.open) dialog.close();
        }
    }

    function open(dialog) {
        closeOthers(dialog);
        const foxy = panel.querySelector('details[data-foxy-widget][open]');
        if (foxy) foxy.open = false;
        lastOpened = dialog;
        dialog.hidden = false;
        if (!dialog.matches(':modal')) {
            if (dialog.open) dialog.close();
            dialog.showModal();
        }
    }

    for (const dialog of dialogs) {
        dialog.addEventListener('cancel', event => {
            event.preventDefault();
            closeOthers();
        });
        dialog.addEventListener('close', () => {
            if (dialog.open) return;
            if (dialog.id === historyId && location.hash === '#' + historyId) {
                history.replaceState(history.state, '', location.pathname + location.search);
            }
            if (dialog === lastOpened && !dialogs.some(other => other.open)) {
                opener(dialog.id)?.focus({ preventScroll: true });
            }
        });
        dialog.addEventListener('click', event => {
            if (event.target !== dialog) return;
            const { left, right, top, bottom } = dialog.getBoundingClientRect();
            if (event.clientX < left || event.clientX > right || event.clientY < top || event.clientY > bottom) {
                closeOthers();
            }
        });
    }

    panel.addEventListener('click', event => {
        const close = event.target.closest('[data-close-modal]');
        if (close?.closest('dialog[data-student-dialog]')) {
            closeOthers();
            return;
        }
        const trigger = event.target.closest('[data-open-modal]');
        const dialog = find(trigger?.dataset.openModal);
        if (dialog) open(dialog);
    });

    const initial = find(panel.dataset.initialDialog) ?? (location.hash === '#' + historyId ? find(historyId) : undefined);
    if (initial) open(initial);
    else closeOthers();

    window.addEventListener('pageshow', event => {
        if (event.persisted) closeOthers();
    });
}
