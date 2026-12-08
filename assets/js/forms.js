document.addEventListener('submit', function (event) {
    const form = event.target;
    const button = form.querySelector('button[type="submit"]');

    if (!button) {
        return;
    }

    button.disabled = true;
    button.textContent = 'Envoi en cours…';
    button.setAttribute('aria-live', 'polite');
});
