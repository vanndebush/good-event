export function initCreateEvent(form) {
    const button = form.querySelector('button[type="submit"]');
    let submitting = false;

    form.addEventListener('submit', (event) => {
        if (submitting) {
            event.preventDefault();
            return;
        }
        submitting = true;
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
        button.textContent = 'Creating event…';
    });

    window.addEventListener('pageshow', () => {
        submitting = false;
        button.disabled = false;
        button.removeAttribute('aria-busy');
        button.textContent = 'Create Event';
    });
}
