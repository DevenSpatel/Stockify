export function initStockMovementForms() {
    const forms = document.querySelectorAll('[data-stock-movement-form]');

    forms.forEach((form) => {
        if (form.dataset.stockMovementInitialized === 'true') {
            return;
        }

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

        form.dataset.stockMovementInitialized = 'true';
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
