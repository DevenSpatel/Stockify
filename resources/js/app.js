document.addEventListener('DOMContentLoaded', () => {
    initPasswordToggles();
    initSidebarDrawer();
    initDeleteConfirmations();
    initSkuGenerator();
    initStockMovementForms();
    initDoubleSubmitGuards();
    initMovementCharts();
});

function initPasswordToggles() {
    const toggles = document.querySelectorAll('[data-password-toggle]');

    toggles.forEach((button) => {
        button.addEventListener('click', () => {
            const targetId = button.getAttribute('data-password-toggle');
            const input = targetId ? document.getElementById(targetId) : null;

            if (!input) {
                return;
            }

            const isHidden = input.getAttribute('type') === 'password';
            input.setAttribute('type', isHidden ? 'text' : 'password');
            button.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
            button.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');

            const showIcon = button.querySelector('[data-icon-show]');
            const hideIcon = button.querySelector('[data-icon-hide]');

            if (showIcon && hideIcon) {
                showIcon.classList.toggle('hidden', isHidden);
                hideIcon.classList.toggle('hidden', !isHidden);
            }
        });
    });
}

function initSidebarDrawer() {
    const sidebar = document.getElementById('stockify-sidebar');
    const backdrop = document.getElementById('stockify-sidebar-backdrop');
    const openButton = document.querySelector('[data-sidebar-open]');
    const closeButton = document.querySelector('[data-sidebar-close]');

    if (!sidebar || !backdrop || !openButton) {
        return;
    }

    const openDrawer = () => {
        sidebar.classList.remove('-translate-x-full');
        sidebar.classList.add('translate-x-0');
        backdrop.classList.remove('hidden');
        openButton.setAttribute('aria-expanded', 'true');
        document.body.classList.add('overflow-hidden', 'lg:overflow-auto');
    };

    const closeDrawer = () => {
        sidebar.classList.add('-translate-x-full');
        sidebar.classList.remove('translate-x-0');
        backdrop.classList.add('hidden');
        openButton.setAttribute('aria-expanded', 'false');
        document.body.classList.remove('overflow-hidden', 'lg:overflow-auto');
    };

    openButton.addEventListener('click', openDrawer);
    backdrop.addEventListener('click', closeDrawer);

    if (closeButton) {
        closeButton.addEventListener('click', closeDrawer);
    }

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !backdrop.classList.contains('hidden')) {
            closeDrawer();
        }
    });
}

function initDeleteConfirmations() {
    const dialog = document.getElementById('stockify-confirm-dialog');
    const titleEl = document.getElementById('stockify-confirm-title');
    const messageEl = document.getElementById('stockify-confirm-message');
    const cancelBtn = dialog?.querySelector('[data-confirm-cancel]');
    const acceptBtn = dialog?.querySelector('[data-confirm-accept]');
    let pendingForm = null;

    document.querySelectorAll('form[data-confirm-delete]').forEach((form) => {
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

    if (!dialog || !cancelBtn || !acceptBtn) {
        return;
    }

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

function initSkuGenerator() {
    const buttons = document.querySelectorAll('[data-generate-sku]');
    const letters = 'ABCDEFGHJKLMNPQRSTUVWXYZ';

    buttons.forEach((button) => {
        button.addEventListener('click', () => {
            const targetId = button.getAttribute('data-generate-sku');
            const input = targetId ? document.getElementById(targetId) : null;

            if (!input) {
                return;
            }

            const digits = String(Math.floor(1000 + Math.random() * 9000));
            let suffix = '';

            for (let i = 0; i < 3; i += 1) {
                suffix += letters.charAt(Math.floor(Math.random() * letters.length));
            }

            input.value = `STK-${digits}-${suffix}`;
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.focus();
        });
    });
}

function initStockMovementForms() {
    const forms = document.querySelectorAll('[data-stock-movement-form]');

    forms.forEach((form) => {
        const productSelect = form.querySelector('[data-product-select]');
        const supplierSelect = form.querySelector('[data-supplier-select]');
        const quantityInput = form.querySelector('[data-quantity-input]');
        const panel = form.querySelector('[data-stock-panel]');
        const productLabelEl = form.querySelector('[data-stock-product-label]');
        const currentEl = form.querySelector('[data-stock-current]');
        const projectedEl = form.querySelector('[data-stock-projected]');
        const warningEl = form.querySelector('[data-stock-warning]');

        if (!productSelect || !quantityInput || !panel || !productLabelEl || !currentEl || !projectedEl || !warningEl) {
            return;
        }

        const mode = panel.getAttribute('data-movement-mode');

        const updateBalancePreview = () => {
            const selectedOption = productSelect.options[productSelect.selectedIndex];
            const hasProduct = selectedOption && selectedOption.value !== '';

            if (!hasProduct) {
                productLabelEl.textContent = 'Select a product to inspect live stock balance.';
                currentEl.textContent = '—';
                projectedEl.textContent = '—';
                projectedEl.classList.remove('text-danger', 'text-accent');
                warningEl.textContent = '';
                warningEl.classList.add('hidden');
                return;
            }

            const currentStock = Number.parseInt(selectedOption.getAttribute('data-stock') || '0', 10);
            const sku = selectedOption.getAttribute('data-sku') || '';
            const name = selectedOption.getAttribute('data-name') || '';

            productLabelEl.textContent = sku ? `${name} (${sku})` : name;
            currentEl.textContent = String(currentStock);

            const rawQty = quantityInput.value.trim();
            const parsedQty = rawQty === '' ? NaN : Number(rawQty);

            projectedEl.classList.remove('text-danger', 'text-accent');
            warningEl.classList.add('hidden');
            warningEl.textContent = '';

            if (!Number.isInteger(parsedQty) || parsedQty <= 0) {
                projectedEl.textContent = '—';
                return;
            }

            const projected = mode === 'stock_in' ? currentStock + parsedQty : currentStock - parsedQty;
            projectedEl.textContent = String(projected);

            if (mode === 'stock_out' && projected < 0) {
                projectedEl.classList.add('text-danger');
                warningEl.textContent = `Requested quantity (${parsedQty}) exceeds available stock (${currentStock}). Negative inventory is not permitted.`;
                warningEl.classList.remove('hidden');
            } else {
                projectedEl.classList.add('text-accent');
            }
        };

        productSelect.addEventListener('change', () => {
            if (supplierSelect) {
                const selectedOption = productSelect.options[productSelect.selectedIndex];
                const defaultSupplierId = selectedOption?.getAttribute('data-supplier-id') || '';
                const matchingSupplierOption = defaultSupplierId !== ''
                    ? Array.from(supplierSelect.options).find((option) => option.value === defaultSupplierId)
                    : null;

                if (matchingSupplierOption) {
                    supplierSelect.value = defaultSupplierId;
                } else {
                    supplierSelect.value = '';
                }
            }

            updateBalancePreview();
        });

        quantityInput.addEventListener('input', updateBalancePreview);
        updateBalancePreview();
    });
}

function initDoubleSubmitGuards() {
    document.querySelectorAll('form[data-disable-on-submit]').forEach((form) => {
        form.addEventListener('submit', () => {
            if (form.dataset.submitting === 'true') {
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

function initMovementCharts() {
    document.querySelectorAll('[data-chart-container]').forEach((container) => {
        const tooltip = container.querySelector('[data-chart-tooltip]');
        const labelEl = tooltip?.querySelector('[data-tooltip-label]');
        const inEl = tooltip?.querySelector('[data-tooltip-in]');
        const outEl = tooltip?.querySelector('[data-tooltip-out]');

        if (!tooltip || !labelEl || !inEl || !outEl) {
            return;
        }

        const showTooltip = (group) => {
            labelEl.textContent = group.getAttribute('data-label') || '';
            inEl.textContent = group.getAttribute('data-in') || '0';
            outEl.textContent = group.getAttribute('data-out') || '0';
            tooltip.classList.remove('hidden');
        };

        const hideTooltip = () => {
            tooltip.classList.add('hidden');
        };

        container.querySelectorAll('[data-chart-group]').forEach((group) => {
            group.addEventListener('pointerenter', () => showTooltip(group));
            group.addEventListener('focus', () => showTooltip(group));
            group.addEventListener('pointerleave', hideTooltip);
            group.addEventListener('blur', hideTooltip);
        });
    });
}
