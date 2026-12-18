export function initSkuGenerator() {
    const buttons = document.querySelectorAll('[data-generate-sku]');
    const letters = 'ABCDEFGHJKLMNPQRSTUVWXYZ';

    buttons.forEach((button) => {
        if (button.dataset.skuGeneratorInitialized === 'true') {
            return;
        }

        button.dataset.skuGeneratorInitialized = 'true';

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
