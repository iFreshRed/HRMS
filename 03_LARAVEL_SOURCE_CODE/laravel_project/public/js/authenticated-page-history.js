window.addEventListener('pagehide', () => {
    document.documentElement.style.visibility = 'hidden';
});

window.addEventListener('pageshow', event => {
    if (event.persisted) {
        window.location.reload();
        return;
    }

    document.documentElement.style.visibility = '';
});
