import { initPasswordToggles } from './modules/password-toggles';
import { initSidebarDrawer } from './modules/sidebar-drawer';
import { initDeleteConfirmations } from './modules/delete-confirmations';
import { initSkuGenerator } from './modules/sku-generator';
import { initDoubleSubmitGuards } from './modules/double-submit-guards';
import { initMovementCharts } from './modules/movement-charts';
import { initValuationExports } from './modules/valuation-exports';
import { initVueIslands } from './modules/vue-islands';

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
    initDoubleSubmitGuards();
    initMovementCharts();
    initValuationExports();
    void initVueIslands();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initApp, { once: true });
} else {
    initApp();
}
