export function initDeleteConfirmations() {
    const dialog = document.getElementById('stockify-confirm-dialog');
    const titleEl = document.getElementById('stockify-confirm-title');
    const messageEl = document.getElementById('stockify-confirm-message');
    const cancelBtn = dialog?.querySelector('[data-confirm-cancel]');
    const acceptBtn = dialog?.querySelector('[data-confirm-accept]');
    let pendingForm = null;

    document.querySelectorAll('form[data-confirm-delete]').forEach((form) => {
        if (form.dataset.confirmDeleteInitialized === 'true') {
            return;
        }

        form.dataset.confirmDeleteInitialized = 'true';

        form.addEventListener('submit', (event) => {
            if (form.dataset.confirmed === 'true') {
                return;
            }

            const message = form.getAttribute('data-confirm-delete') || 'Are you sure you want to continue?';
            const title = form.getAttribute('data-confirm-title') || 'Confirm Deletion';
            const buttonLabel = form.getAttribute('data-confirm-button') || 'Delete';
            const variant = form.getAttribute('data-confirm-variant') || 'danger';

            if (!dialog || typeof dialog.showModal !== 'function' || !messageEl) {
                if (!window.confirm(message)) {
                    event.preventDefault();
                }

                return;
            }

            event.preventDefault();
            pendingForm = form;

            if (titleEl) {
                titleEl.textContent = title;
            }

            messageEl.textContent = message;

            if (acceptBtn) {
                acceptBtn.textContent = buttonLabel;
                acceptBtn.classList.remove('bg-danger', 'bg-accent', 'hover:bg-accent-hover', 'hover:opacity-90');

                if (variant === 'accent') {
                    acceptBtn.classList.add('bg-accent', 'hover:bg-accent-hover');
                } else {
                    acceptBtn.classList.add('bg-danger', 'hover:opacity-90');
                }
            }

            dialog.showModal();
        });
    });

    if (!dialog || !cancelBtn || !acceptBtn || dialog.dataset.confirmDialogInitialized === 'true') {
        return;
    }

    dialog.dataset.confirmDialogInitialized = 'true';

    const closeDialog = () => {
        pendingForm = null;
        if (dialog.open) {
            dialog.close();
        }
    };

    cancelBtn.addEventListener('click', closeDialog);

    acceptBtn.addEventListener('click', () => {
        const form = pendingForm;
        closeDialog();

        if (form) {
            form.dataset.confirmed = 'true';
            form.submit();
        }
    });

    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) {
            closeDialog();
        }
    });
}
