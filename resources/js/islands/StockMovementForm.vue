<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps({
    mode: {
        type: String,
        required: true,
        validator: (value) => value === 'stock_in' || value === 'stock_out',
    },
    products: {
        type: Array,
        default: () => [],
    },
    suppliers: {
        type: Array,
        default: () => [],
    },
    initialValues: {
        type: Object,
        default: () => ({}),
    },
    isCorrecting: {
        type: Boolean,
        default: false,
    },
    errors: {
        type: Object,
        default: () => ({}),
    },
});

const isStockIn = computed(() => props.mode === 'stock_in');

const selectedProductId = ref(String(props.initialValues.product_id ?? ''));
const selectedSupplierId = ref(String(props.initialValues.supplier_id ?? ''));
const quantity = ref(String(props.initialValues.quantity ?? ''));
const referenceNumber = ref(String(props.initialValues.reference_number ?? ''));
const transactionDate = ref(String(props.initialValues.transaction_date ?? ''));
const notes = ref(String(props.initialValues.notes ?? ''));

const selectedProduct = computed(() => {
    if (selectedProductId.value === '') {
        return null;
    }

    return props.products.find((product) => String(product.id) === selectedProductId.value) ?? null;
});

function formatProductLabel(product) {
    return `${product.name} (${product.sku})`;
}

const searchQuery = ref(selectedProduct.value ? formatProductLabel(selectedProduct.value) : '');
const isFiltering = ref(false);
const isDropdownOpen = ref(false);
const highlightedIndex = ref(0);
const comboboxRef = ref(null);
const searchInputRef = ref(null);

const filteredProducts = computed(() => {
    if (!isFiltering.value) {
        return props.products;
    }

    const query = searchQuery.value.trim().toLowerCase();

    if (query === '') {
        return props.products;
    }

    return props.products.filter((product) => {
        const name = String(product.name ?? '').toLowerCase();
        const sku = String(product.sku ?? '').toLowerCase();
        const combined = `${name} (${sku})`;

        return name.includes(query) || sku.includes(query) || combined.includes(query);
    });
});

watch(filteredProducts, (list) => {
    if (list.length === 0) {
        highlightedIndex.value = -1;
        return;
    }

    const selectedIdx = list.findIndex((product) => String(product.id) === selectedProductId.value);
    highlightedIndex.value = selectedIdx >= 0 ? selectedIdx : 0;
});

function syncSupplierFromProduct(product) {
    if (!isStockIn.value) {
        return;
    }

    if (!product || product.supplier_id === null || product.supplier_id === undefined || product.supplier_archived) {
        selectedSupplierId.value = '';
        return;
    }

    const defaultSupplierId = String(product.supplier_id);
    const hasActiveSupplier = props.suppliers.some((supplier) => String(supplier.id) === defaultSupplierId);

    selectedSupplierId.value = hasActiveSupplier ? defaultSupplierId : '';
}

function openDropdown() {
    if (props.products.length === 0) {
        return;
    }

    isDropdownOpen.value = true;

    if (!isFiltering.value) {
        const selectedIdx = filteredProducts.value.findIndex(
            (product) => String(product.id) === selectedProductId.value,
        );
        highlightedIndex.value = selectedIdx >= 0 ? selectedIdx : 0;
    }
}

function closeDropdown() {
    isDropdownOpen.value = false;
    isFiltering.value = false;
    searchQuery.value = selectedProduct.value ? formatProductLabel(selectedProduct.value) : '';
}

function handleSearchInput(event) {
    searchQuery.value = event.target.value;
    isFiltering.value = true;
    isDropdownOpen.value = true;
}

function selectProduct(product) {
    selectedProductId.value = String(product.id);
    searchQuery.value = formatProductLabel(product);
    isFiltering.value = false;
    isDropdownOpen.value = false;
    syncSupplierFromProduct(product);
}

function clearProductSelection() {
    selectedProductId.value = '';
    searchQuery.value = '';
    isFiltering.value = true;
    syncSupplierFromProduct(null);
    openDropdown();
    searchInputRef.value?.focus();
}

function handleSearchKeydown(event) {
    if (event.key === 'ArrowDown') {
        event.preventDefault();

        if (!isDropdownOpen.value) {
            openDropdown();
            return;
        }

        if (filteredProducts.value.length > 0) {
            highlightedIndex.value = (highlightedIndex.value + 1) % filteredProducts.value.length;
        }

        return;
    }

    if (event.key === 'ArrowUp') {
        event.preventDefault();

        if (!isDropdownOpen.value) {
            openDropdown();
            return;
        }

        if (filteredProducts.value.length > 0) {
            highlightedIndex.value =
                (highlightedIndex.value - 1 + filteredProducts.value.length) % filteredProducts.value.length;
        }

        return;
    }

    if (event.key === 'Enter' && isDropdownOpen.value) {
        event.preventDefault();
        const candidate = filteredProducts.value[highlightedIndex.value];

        if (candidate) {
            selectProduct(candidate);
        }

        return;
    }

    if (event.key === 'Escape' && isDropdownOpen.value) {
        event.preventDefault();
        closeDropdown();
    }
}

function handleDocumentPointerDown(event) {
    if (comboboxRef.value && !comboboxRef.value.contains(event.target)) {
        closeDropdown();
    }
}

onMounted(() => {
    document.addEventListener('pointerdown', handleDocumentPointerDown);
});

onBeforeUnmount(() => {
    document.removeEventListener('pointerdown', handleDocumentPointerDown);
});

const parsedQuantity = computed(() => {
    const raw = String(quantity.value ?? '').trim();

    if (raw === '') {
        return Number.NaN;
    }

    const num = Number(raw);

    return Number.isInteger(num) && num > 0 ? num : Number.NaN;
});

const hasValidQuantity = computed(() => Number.isInteger(parsedQuantity.value) && parsedQuantity.value > 0);

const projectedStock = computed(() => {
    if (!selectedProduct.value || !hasValidQuantity.value) {
        return null;
    }

    const currentStock = Number.parseInt(String(selectedProduct.value.quantity ?? 0), 10);

    return isStockIn.value ? currentStock + parsedQuantity.value : currentStock - parsedQuantity.value;
});

const isNegativeStockWarning = computed(
    () => !isStockIn.value && projectedStock.value !== null && projectedStock.value < 0,
);

const stockWarningMessage = computed(() => {
    if (!isNegativeStockWarning.value || !selectedProduct.value) {
        return '';
    }

    return `Requested quantity (${parsedQuantity.value}) exceeds available stock (${selectedProduct.value.quantity}). Negative inventory is not permitted.`;
});
</script>

<template>
    <div class="space-y-6">
        <div class="space-y-4">
            <div>
                <h2 class="text-sm font-semibold text-ink">Product &amp; Stock Balance</h2>
                <p class="text-xs text-ink-muted">
                    {{
                        isStockIn
                            ? 'Search by product name or SKU to select the item receiving inbound inventory.'
                            : 'Search by product name or SKU and verify available stock before confirming dispatch.'
                    }}
                </p>
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div ref="comboboxRef" class="sm:col-span-2">
                    <label for="product-search-input" class="block text-sm font-medium text-ink">
                        Product <span class="text-danger" aria-hidden="true">*</span>
                    </label>

                    <input type="hidden" name="product_id" :value="selectedProductId">

                    <div class="relative mt-1.5">
                        <svg
                            class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-ink-subtle"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.5"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
                        >
                            <circle cx="11" cy="11" r="8" />
                            <path d="m21 21-4.3-4.3" />
                        </svg>

                        <input
                            id="product-search-input"
                            ref="searchInputRef"
                            type="text"
                            role="combobox"
                            autocomplete="off"
                            :disabled="products.length === 0"
                            :value="searchQuery"
                            :aria-expanded="isDropdownOpen ? 'true' : 'false'"
                            aria-controls="product-search-listbox"
                            aria-autocomplete="list"
                            :placeholder="
                                products.length === 0
                                    ? 'No active products available'
                                    : 'Search by product name or SKU...'
                            "
                            class="block w-full rounded-md border bg-surface py-2 pr-16 pl-9 text-sm text-ink placeholder:text-ink-subtle focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20 disabled:cursor-not-allowed disabled:bg-surface-subtle"
                            :class="errors.product_id ? 'border-danger' : 'border-line-strong'"
                            @focus="openDropdown"
                            @click="openDropdown"
                            @input="handleSearchInput"
                            @keydown="handleSearchKeydown"
                        >

                        <div class="absolute inset-y-0 right-0 flex items-center gap-1 pr-2">
                            <button
                                v-if="selectedProductId !== '' || searchQuery !== ''"
                                type="button"
                                aria-label="Clear product selection"
                                class="rounded p-1 text-ink-subtle transition-colors duration-150 hover:bg-surface-subtle hover:text-ink"
                                @click="clearProductSelection"
                            >
                                <svg
                                    class="h-3.5 w-3.5"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    aria-hidden="true"
                                >
                                    <path d="M18 6 6 18" />
                                    <path d="m6 6 12 12" />
                                </svg>
                            </button>

                            <button
                                type="button"
                                :disabled="products.length === 0"
                                :aria-label="isDropdownOpen ? 'Close product list' : 'Open product list'"
                                class="rounded p-1 text-ink-muted transition-colors duration-150 hover:bg-surface-subtle hover:text-ink disabled:cursor-not-allowed"
                                @click="isDropdownOpen ? closeDropdown() : (openDropdown(), searchInputRef?.focus())"
                            >
                                <svg
                                    class="h-4 w-4 transition-transform duration-150"
                                    :class="{ 'rotate-180': isDropdownOpen }"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.75"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    aria-hidden="true"
                                >
                                    <path d="m6 9 6 6 6-6" />
                                </svg>
                            </button>
                        </div>

                        <div
                            v-if="isDropdownOpen"
                            id="product-search-listbox"
                            role="listbox"
                            aria-label="Matching products"
                            class="absolute z-30 mt-1 max-h-64 w-full overflow-y-auto rounded-md border border-line bg-surface py-1 shadow-md"
                        >
                            <div
                                v-if="filteredProducts.length === 0"
                                class="px-3.5 py-3 text-xs text-ink-muted"
                            >
                                No products matched &ldquo;{{ searchQuery.trim() }}&rdquo;.
                            </div>

                            <button
                                v-for="(product, index) in filteredProducts"
                                :key="product.id"
                                type="button"
                                role="option"
                                :aria-selected="String(product.id) === selectedProductId ? 'true' : 'false'"
                                class="flex w-full items-center justify-between gap-3 px-3.5 py-2 text-left text-sm transition-colors duration-100"
                                :class="[
                                    index === highlightedIndex ? 'bg-surface-subtle' : 'hover:bg-surface-subtle',
                                    String(product.id) === selectedProductId ? 'font-medium text-accent' : 'text-ink',
                                ]"
                                @mouseenter="highlightedIndex = index"
                                @click="selectProduct(product)"
                            >
                                <div class="min-w-0">
                                    <p class="truncate">{{ product.name }}</p>
                                    <p class="font-mono text-xs text-ink-subtle">{{ product.sku }}</p>
                                </div>

                                <div class="flex shrink-0 items-center gap-2">
                                    <span
                                        class="rounded border px-2 py-0.5 font-mono text-xs"
                                        :class="
                                            !isStockIn && Number(product.quantity) === 0
                                                ? 'border-danger-border bg-danger-soft text-danger'
                                                : 'border-line bg-surface-subtle text-ink-muted'
                                        "
                                    >
                                        {{ isStockIn ? 'Current' : 'Available' }}: {{ product.quantity }}
                                    </span>

                                    <svg
                                        v-if="String(product.id) === selectedProductId"
                                        class="h-4 w-4 text-accent"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        aria-hidden="true"
                                    >
                                        <path d="M20 6 9 17l-5-5" />
                                    </svg>
                                </div>
                            </button>
                        </div>
                    </div>

                    <p v-if="errors.product_id" class="mt-1.5 text-xs font-medium text-danger">
                        {{ errors.product_id }}
                    </p>
                </div>

                <div class="sm:col-span-2 rounded-md border border-line bg-surface-subtle px-4 py-3">
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <p class="text-xs font-medium uppercase tracking-wider text-ink-muted">
                                {{ isStockIn ? 'Current Stock on Hand' : 'Available Stock' }}
                            </p>
                            <p class="mt-0.5 text-xs text-ink-muted">
                                <template v-if="selectedProduct">
                                    {{ selectedProduct.name }} ({{ selectedProduct.sku }})
                                </template>
                                <template v-else>
                                    Select a product to inspect live stock balance.
                                </template>
                            </p>
                        </div>

                        <div class="flex items-baseline gap-4">
                            <div class="text-left sm:text-right">
                                <span class="block text-[11px] uppercase tracking-wider text-ink-subtle">On Hand</span>
                                <span class="font-mono text-lg font-semibold text-ink">
                                    {{ selectedProduct ? selectedProduct.quantity : '—' }}
                                </span>
                            </div>
                            <div class="border-l border-line pl-4 text-left sm:text-right">
                                <span class="block text-[11px] uppercase tracking-wider text-ink-subtle">After Movement</span>
                                <span
                                    class="font-mono text-lg font-semibold"
                                    :class="
                                        projectedStock === null
                                            ? 'text-ink'
                                            : isNegativeStockWarning
                                              ? 'text-danger'
                                              : 'text-accent'
                                    "
                                >
                                    {{ projectedStock !== null ? projectedStock : '—' }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <p
                        v-if="isNegativeStockWarning"
                        class="mt-2 text-xs font-medium text-danger"
                        role="alert"
                    >
                        {{ stockWarningMessage }}
                    </p>
                </div>
            </div>
        </div>

        <div class="space-y-4 border-t border-line pt-5">
            <div>
                <h2 class="text-sm font-semibold text-ink">Movement Details</h2>
                <p class="text-xs text-ink-muted">
                    {{
                        isStockIn
                            ? 'Specify incoming quantity, supplier source, reference, and receipt timestamp.'
                            : 'Specify outgoing quantity, dispatch reference, and movement timestamp.'
                    }}
                </p>
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                    <label for="quantity" class="block text-sm font-medium text-ink">
                        {{ isStockIn ? 'Incoming Quantity' : 'Outgoing Quantity' }}
                        <span class="text-danger" aria-hidden="true">*</span>
                    </label>
                    <input
                        id="quantity"
                        v-model="quantity"
                        name="quantity"
                        type="number"
                        min="1"
                        step="1"
                        required
                        placeholder="Enter whole units (e.g. 25)"
                        class="mt-1.5 block w-full rounded-md border bg-surface px-3 py-2 font-mono text-sm text-ink placeholder:text-ink-subtle focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20"
                        :class="errors.quantity ? 'border-danger' : 'border-line-strong'"
                    >
                    <p v-if="errors.quantity" class="mt-1.5 text-xs font-medium text-danger">
                        {{ errors.quantity }}
                    </p>
                </div>

                <div v-if="isStockIn">
                    <label for="supplier_id" class="block text-sm font-medium text-ink">
                        Supplier <span class="text-danger" aria-hidden="true">*</span>
                    </label>
                    <select
                        id="supplier_id"
                        v-model="selectedSupplierId"
                        name="supplier_id"
                        required
                        class="mt-1.5 block w-full rounded-md border bg-surface px-3 py-2 text-sm text-ink focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20"
                        :class="errors.supplier_id ? 'border-danger' : 'border-line-strong'"
                    >
                        <option value="">Select a supplier</option>
                        <option
                            v-for="supplier in suppliers"
                            :key="supplier.id"
                            :value="String(supplier.id)"
                        >
                            {{ supplier.name }}
                        </option>
                    </select>
                    <p v-if="errors.supplier_id" class="mt-1.5 text-xs font-medium text-danger">
                        {{ errors.supplier_id }}
                    </p>
                </div>

                <div>
                    <label for="reference_number" class="block text-sm font-medium text-ink">
                        Reference Number <span class="text-xs font-normal text-ink-subtle">(optional)</span>
                    </label>
                    <input
                        id="reference_number"
                        v-model="referenceNumber"
                        name="reference_number"
                        type="text"
                        maxlength="100"
                        :placeholder="isStockIn ? 'e.g. PO-2026-0142' : 'e.g. DSP-2026-0089'"
                        class="mt-1.5 block w-full rounded-md border bg-surface px-3 py-2 font-mono text-sm text-ink placeholder:text-ink-subtle focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20"
                        :class="errors.reference_number ? 'border-danger' : 'border-line-strong'"
                    >
                    <p v-if="errors.reference_number" class="mt-1.5 text-xs font-medium text-danger">
                        {{ errors.reference_number }}
                    </p>
                </div>

                <div :class="isStockIn ? '' : 'sm:col-span-2 sm:max-w-sm'">
                    <label for="transaction_date" class="block text-sm font-medium text-ink">
                        Transaction Date <span class="text-danger" aria-hidden="true">*</span>
                    </label>
                    <input
                        id="transaction_date"
                        v-model="transactionDate"
                        name="transaction_date"
                        type="datetime-local"
                        required
                        class="mt-1.5 block w-full rounded-md border bg-surface px-3 py-2 font-mono text-sm text-ink focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20"
                        :class="errors.transaction_date ? 'border-danger' : 'border-line-strong'"
                    >
                    <p v-if="errors.transaction_date" class="mt-1.5 text-xs font-medium text-danger">
                        {{ errors.transaction_date }}
                    </p>
                </div>

                <div class="sm:col-span-2">
                    <label for="notes" class="block text-sm font-medium text-ink">
                        Notes
                        <span v-if="isCorrecting" class="text-danger" aria-hidden="true">*</span>
                        <span v-else class="text-xs font-normal text-ink-subtle">(optional)</span>
                    </label>
                    <textarea
                        id="notes"
                        v-model="notes"
                        name="notes"
                        rows="3"
                        maxlength="2000"
                        :required="isCorrecting"
                        :placeholder="
                            isStockIn
                                ? 'Delivery condition, invoice details, or receiving remarks.'
                                : 'Dispatch destination, fulfillment order, or adjustment reason.'
                        "
                        class="mt-1.5 block w-full rounded-md border bg-surface px-3 py-2 text-sm text-ink placeholder:text-ink-subtle focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/20"
                        :class="errors.notes ? 'border-danger' : 'border-line-strong'"
                    />
                    <p v-if="errors.notes" class="mt-1.5 text-xs font-medium text-danger">
                        {{ errors.notes }}
                    </p>
                </div>
            </div>
        </div>

        <div class="rounded-md border border-line bg-surface-subtle px-3.5 py-2.5 text-xs text-ink-muted">
            Stock calculations are verified and locked atomically on the server. Recorded transactions are immutable and cannot be edited or deleted.
        </div>
    </div>
</template>
