import { initPasswordToggles } from './modules/password-toggles';
import { initSidebarDrawer } from './modules/sidebar-drawer';
import { initDeleteConfirmations } from './modules/delete-confirmations';
import { initSkuGenerator } from './modules/sku-generator';
import { initStockMovementForms } from './modules/stock-movement-forms';
import { initDoubleSubmitGuards } from './modules/double-submit-guards';
import { initMovementCharts } from './modules/movement-charts';

let isInitialized = false;

function initApp() {
    if (isInitialized) {
        return;
    }

    isInitialized = true;

    initPasswordToggles();
    initSidebarDrawer();
    initDeleteConfirmations();
    initSkuGenerator();
    initStockMovementForms();
    initDoubleSubmitGuards();
    initMovementCharts();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initApp, { once: true });
} else {
    initApp();
}
