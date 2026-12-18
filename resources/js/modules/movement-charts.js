export function initMovementCharts() {
    document.querySelectorAll('[data-chart-container]').forEach((container) => {
        if (container.dataset.chartInitialized === 'true') {
            return;
        }

        const tooltip = container.querySelector('[data-chart-tooltip]');
        const labelEl = tooltip?.querySelector('[data-tooltip-label]');
        const inEl = tooltip?.querySelector('[data-tooltip-in]');
        const outEl = tooltip?.querySelector('[data-tooltip-out]');

        if (!tooltip || !labelEl || !inEl || !outEl) {
            return;
        }

        container.dataset.chartInitialized = 'true';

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
