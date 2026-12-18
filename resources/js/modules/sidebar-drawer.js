export function initSidebarDrawer() {
    const sidebar = document.getElementById('stockify-sidebar');
    const backdrop = document.getElementById('stockify-sidebar-backdrop');
    const openButton = document.querySelector('[data-sidebar-open]');
    const closeButton = document.querySelector('[data-sidebar-close]');

    if (!sidebar || !backdrop || !openButton) {
        return;
    }

    if (sidebar.dataset.sidebarDrawerInitialized === 'true') {
        return;
    }

    sidebar.dataset.sidebarDrawerInitialized = 'true';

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
