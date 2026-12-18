const islandModules = import.meta.glob('../islands/**/*.vue');

function normalizeIslandKey(value) {
    return String(value ?? '')
        .trim()
        .replace(/^\.\//, '')
        .replace(/\.vue$/i, '')
        .split('/')
        .filter(Boolean)
        .map((segment) =>
            segment
                .replace(/([a-z0-9])([A-Z])/g, '$1-$2')
                .replace(/[\s_]+/g, '-')
                .toLowerCase(),
        )
        .join('/');
}

const islandRegistry = new Map();

for (const [path, loader] of Object.entries(islandModules)) {
    const relativePath = path.replace(/^\.\.\/islands\//, '').replace(/\.vue$/i, '');
    islandRegistry.set(relativePath, loader);
    islandRegistry.set(normalizeIslandKey(relativePath), loader);
}

function resolveIslandLoader(name) {
    const trimmed = String(name ?? '').trim();

    if (trimmed === '') {
        return null;
    }

    return islandRegistry.get(trimmed) ?? islandRegistry.get(normalizeIslandKey(trimmed)) ?? null;
}

function parseIslandProps(element, islandName) {
    let rawJson = element.getAttribute('data-vue-props');

    if (rawJson === null) {
        const inlineScript = element.querySelector('script[type="application/json"][data-vue-props]');

        if (inlineScript) {
            rawJson = inlineScript.textContent;
        }
    }

    if (rawJson === null) {
        const propsElementId = element.getAttribute('data-vue-props-id');

        if (propsElementId) {
            const propsElement = document.getElementById(propsElementId);
            rawJson = propsElement ? propsElement.textContent : null;
        }
    }

    if (rawJson === null || rawJson.trim() === '') {
        return {};
    }

    try {
        const parsed = JSON.parse(rawJson);

        if (parsed !== null && typeof parsed === 'object' && !Array.isArray(parsed)) {
            return parsed;
        }

        console.warn(`[Vue Islands] Expected object props for "${islandName}", received ${typeof parsed}.`);
        return {};
    } catch (error) {
        console.error(`[Vue Islands] Failed to parse JSON props for "${islandName}".`, error);
        return {};
    }
}

export async function initVueIslands(root = document) {
    const targets = Array.from(root.querySelectorAll('[data-vue-island]')).filter(
        (element) =>
            element.dataset.vueIslandMounted !== 'true' &&
            element.dataset.vueIslandMounted !== 'pending',
    );

    if (targets.length === 0) {
        return [];
    }

    const pendingMounts = [];

    for (const element of targets) {
        const islandName = element.getAttribute('data-vue-island');
        const loader = resolveIslandLoader(islandName);

        if (!loader) {
            console.warn(`[Vue Islands] Unknown island "${islandName}".`);
            continue;
        }

        element.dataset.vueIslandMounted = 'pending';
        const props = parseIslandProps(element, islandName);
        pendingMounts.push({ element, islandName, loader, props });
    }

    if (pendingMounts.length === 0) {
        return [];
    }

    const { createApp } = await import('vue');

    const mountedApps = await Promise.all(
        pendingMounts.map(async ({ element, islandName, loader, props }) => {
            try {
                const componentModule = await loader();
                const component = componentModule?.default ?? componentModule;
                const app = createApp(component, props);

                app.mount(element);
                element.dataset.vueIslandMounted = 'true';

                return app;
            } catch (error) {
                element.dataset.vueIslandMounted = 'error';
                console.error(`[Vue Islands] Failed to mount "${islandName}".`, error);
                return null;
            }
        }),
    );

    return mountedApps.filter(Boolean);
}
