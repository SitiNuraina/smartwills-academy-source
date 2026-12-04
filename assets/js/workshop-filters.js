(() => {
    const form = document.querySelector('.class-recording-filters');
    if (!form) return;
    form.querySelectorAll('select').forEach(select => {
        select.addEventListener('change', () => form.requestSubmit());
    });
    form.querySelector('input[type="search"]')?.addEventListener('keydown', event => {
        if (event.key === 'Enter' && !event.isComposing) {
            event.preventDefault();
            form.requestSubmit();
        }
    });
})();
