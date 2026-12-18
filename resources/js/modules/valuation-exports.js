const STATUS_CLASSES = {
    pending: 'border-line bg-surface-subtle text-ink-muted',
    processing: 'border-warning-border bg-warning-soft text-warning',
    completed: 'border-accent-border bg-accent-soft text-accent',
    failed: 'border-danger-border bg-danger-soft text-danger',
};

const BASE_BADGE_CLASS = 'inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium';

export function initValuationExports() {
    const activeRows = Array.from(document.querySelectorAll('[data-valuation-export-row][data-status-url]'));

    if (activeRows.length === 0) {
        return;
    }

    const pollRow = async (row) => {
        const url = row.dataset.statusUrl;
        if (!url) {
            return;
        }

        try {
            const response = await fetch(url, {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });

            if (!response.ok) {
                return;
            }

            const payload = await response.json();
            updateRow(row, payload);
        } catch {
            // Keep silent on transient network issues and retry on next interval.
        }
    };

    const intervalId = window.setInterval(() => {
        const remaining = activeRows.filter((row) => row.dataset.statusUrl);
        if (remaining.length === 0) {
            window.clearInterval(intervalId);
            return;
        }

        remaining.forEach((row) => {
            void pollRow(row);
        });
    }, 2000);
}

function updateRow(row, payload) {
    const status = payload.status;
    row.dataset.exportStatus = status;

    const badge = row.querySelector('[data-export-status-badge]');
    if (badge) {
        badge.textContent = payload.status_label || status;
        badge.className = `${BASE_BADGE_CLASS} ${STATUS_CLASSES[status] || STATUS_CLASSES.pending}`;
    }

    const errorEl = row.querySelector('[data-export-error]');
    if (errorEl) {
        if (status === 'failed' && payload.error_message) {
            errorEl.textContent = payload.error_message;
            errorEl.classList.remove('hidden');
        } else {
            errorEl.textContent = '';
            errorEl.classList.add('hidden');
        }
    }

    const actionEl = row.querySelector('[data-export-action]');
    if (actionEl) {
        if (status === 'completed' && payload.download_url) {
            const link = document.createElement('a');
            link.href = payload.download_url;
            link.textContent = 'Download PDF';
            link.className =
                'inline-flex items-center rounded-md border border-accent-border bg-accent-soft px-3 py-1.5 font-medium text-accent transition-colors duration-150 hover:bg-accent hover:text-white';
            actionEl.replaceChildren(link);
        } else if (status === 'failed') {
            const span = document.createElement('span');
            span.className = 'text-ink-subtle';
            span.textContent = 'Unavailable';
            actionEl.replaceChildren(span);
        }
    }

    if (status === 'completed' || status === 'failed') {
        delete row.dataset.statusUrl;
    }
}
