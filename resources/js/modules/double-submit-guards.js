export function initDoubleSubmitGuards() {
    document.querySelectorAll('form[data-disable-on-submit]').forEach((form) => {
        if (form.dataset.doubleSubmitGuardInitialized === 'true') {
            return;
        }

        form.dataset.doubleSubmitGuardInitialized = 'true';

        form.addEventListener('submit', (event) => {
            if (form.dataset.submitting === 'true') {
                event.preventDefault();
                return;
            }

            if (event.defaultPrevented) {
                return;
            }

            form.dataset.submitting = 'true';
            const button = form.querySelector('[data-submit-button]');

            if (button) {
                button.disabled = true;
                button.textContent = 'Processing...';
            }
        });
    });
}
