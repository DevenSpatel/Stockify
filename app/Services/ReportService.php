<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockTransaction;
use App\Models\Supplier;
use App\StockTransactionType;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReportService
{
    /**
     * Retrieve lightweight filter option lists for report filter controls.
     *
     * @return array{
     *     products: Collection<int, Product>,
     *     categories: Collection<int, Category>,
     *     suppliers: Collection<int, Supplier>,
     * }
     */
    public function getFilterOptions(bool $includeArchived = false): array
    {
        $productsQuery = $includeArchived ? Product::withTrashed() : Product::query();

        return [
            'products' => $productsQuery->orderBy('name')->get(['id', 'name', 'sku', 'deleted_at']),
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'suppliers' => Supplier::withTrashed()->orderBy('name')->get(['id', 'name', 'deleted_at']),
        ];
    }

    /**
     * Compute overview metrics for the Reports directory hub.
     *
     * @return array{
     *     total_products: int,
     *     total_units: int,
     *     low_stock_count: int,
     *     out_of_stock_count: int,
     *     stock_in_count: int,
     *     stock_out_count: int,
     *     total_purchase_value: float,
     *     total_selling_value: float,
     * }
     */
    public function getReportsHubSummary(): array
    {
        $catalogSummary = Product::catalogSummary();

        $movementStats = StockTransaction::query()
            ->toBase()
            ->selectRaw('COALESCE(SUM(CASE WHEN type = ? THEN 1 ELSE 0 END), 0) as stock_in_count', [StockTransactionType::StockIn->value])
            ->selectRaw('COALESCE(SUM(CASE WHEN type = ? THEN 1 ELSE 0 END), 0) as stock_out_count', [StockTransactionType::StockOut->value])
            ->first();

        return [
            'total_products' => $catalogSummary['total_products'],
            'total_units' => $catalogSummary['total_units'],
            'low_stock_count' => $catalogSummary['low_stock_count'],
            'out_of_stock_count' => $catalogSummary['out_of_stock_count'],
            'stock_in_count' => (int) ($movementStats->stock_in_count ?? 0),
            'stock_out_count' => (int) ($movementStats->stock_out_count ?? 0),
            'total_purchase_value' => $catalogSummary['total_purchase_value'],
            'total_selling_value' => $catalogSummary['total_selling_value'],
        ];
    }

    /**
     * Build the Inventory Report dataset with filtered summary totals.
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     products: LengthAwarePaginator,
     *     summary: array{
     *         total_skus: int,
     *         total_units: int,
     *         total_purchase_value: float,
     *         total_selling_value: float,
     *     },
     * }
     */
    public function getInventoryReport(array $filters, int $perPage = 15): array
    {
        $baseQuery = Product::query();
        $this->applyProductFilters($baseQuery, $filters);

        $summaryRow = (clone $baseQuery)
            ->toBase()
            ->selectRaw('COUNT(*) as total_skus')
            ->selectRaw('COALESCE(SUM(quantity), 0) as total_units')
            ->selectRaw('COALESCE(SUM(quantity * purchase_price), 0) as total_purchase_value')
            ->selectRaw('COALESCE(SUM(quantity * selling_price), 0) as total_selling_value')
            ->first();

        $products = (clone $baseQuery)
            ->with(['category:id,name', 'supplier:id,name,deleted_at'])
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();

        return [
            'products' => $products,
            'summary' => [
                'total_skus' => (int) ($summaryRow->total_skus ?? 0),
                'total_units' => (int) ($summaryRow->total_units ?? 0),
                'total_purchase_value' => round((float) ($summaryRow->total_purchase_value ?? 0), 2),
                'total_selling_value' => round((float) ($summaryRow->total_selling_value ?? 0), 2),
            ],
        ];
    }

    /**
     * Build the Stock In Report dataset for inbound transactions.
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     transactions: LengthAwarePaginator,
     *     summary: array{
     *         total_transactions: int,
     *         total_quantity: int,
     *     },
     * }
     */
    public function getStockInReport(array $filters, int $perPage = 15): array
    {
        $filters['type'] = StockTransactionType::StockIn->value;

        $baseQuery = StockTransaction::query();
        $this->applyTransactionFilters($baseQuery, $filters);

        $summaryRow = (clone $baseQuery)
            ->toBase()
            ->selectRaw('COUNT(*) as total_transactions')
            ->selectRaw('COALESCE(SUM(quantity), 0) as total_quantity')
            ->first();

        $transactions = (clone $baseQuery)
            ->with([
                'product:id,name,sku,category_id,supplier_id,deleted_at',
                'product.category:id,name',
                'supplier:id,name,deleted_at',
            ])
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return [
            'transactions' => $transactions,
            'summary' => [
                'total_transactions' => (int) ($summaryRow->total_transactions ?? 0),
                'total_quantity' => (int) ($summaryRow->total_quantity ?? 0),
            ],
        ];
    }

    /**
     * Build the Stock Out Report dataset for outbound transactions.
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     transactions: LengthAwarePaginator,
     *     summary: array{
     *         total_transactions: int,
     *         total_quantity: int,
     *     },
     * }
     */
    public function getStockOutReport(array $filters, int $perPage = 15): array
    {
        $filters['type'] = StockTransactionType::StockOut->value;

        $baseQuery = StockTransaction::query();
        $this->applyTransactionFilters($baseQuery, $filters);

        $summaryRow = (clone $baseQuery)
            ->toBase()
            ->selectRaw('COUNT(*) as total_transactions')
            ->selectRaw('COALESCE(SUM(quantity), 0) as total_quantity')
            ->first();

        $transactions = (clone $baseQuery)
            ->with([
                'product:id,name,sku,category_id,supplier_id,deleted_at',
                'product.category:id,name',
            ])
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return [
            'transactions' => $transactions,
            'summary' => [
                'total_transactions' => (int) ($summaryRow->total_transactions ?? 0),
                'total_quantity' => (int) ($summaryRow->total_quantity ?? 0),
            ],
        ];
    }

    /**
     * Build the combined Stock Movement Report dataset across inbound and outbound activity.
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     transactions: LengthAwarePaginator,
     *     summary: array{
     *         total_transactions: int,
     *         total_stock_in: int,
     *         total_stock_out: int,
     *         net_change: int,
     *     },
     * }
     */
    public function getStockMovementReport(array $filters, int $perPage = 15): array
    {
        $baseQuery = StockTransaction::query();
        $this->applyTransactionFilters($baseQuery, $filters);

        $summaryRow = (clone $baseQuery)
            ->toBase()
            ->selectRaw('COUNT(*) as total_transactions')
            ->selectRaw('COALESCE(SUM(CASE WHEN type = ? THEN quantity ELSE 0 END), 0) as total_stock_in', [StockTransactionType::StockIn->value])
            ->selectRaw('COALESCE(SUM(CASE WHEN type = ? THEN quantity ELSE 0 END), 0) as total_stock_out', [StockTransactionType::StockOut->value])
            ->first();

        $totalIn = (int) ($summaryRow->total_stock_in ?? 0);
        $totalOut = (int) ($summaryRow->total_stock_out ?? 0);

        $transactions = (clone $baseQuery)
            ->with([
                'product:id,name,sku,category_id,supplier_id,deleted_at',
                'product.category:id,name',
                'supplier:id,name,deleted_at',
            ])
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return [
            'transactions' => $transactions,
            'summary' => [
                'total_transactions' => (int) ($summaryRow->total_transactions ?? 0),
                'total_stock_in' => $totalIn,
                'total_stock_out' => $totalOut,
                'net_change' => $totalIn - $totalOut,
            ],
        ];
    }

    /**
     * Build the Low Stock Report dataset for products at or below configured thresholds.
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     products: LengthAwarePaginator,
     *     summary: array{
     *         total_alerting: int,
     *         low_stock_count: int,
     *         out_of_stock_count: int,
     *     },
     * }
     */
    public function getLowStockReport(array $filters, int $perPage = 15): array
    {
        $baseQuery = Product::query();
        $this->applyProductFilters($baseQuery, $filters);

        $statusFilter = $filters['stock_status'] ?? 'all';

        if ($statusFilter === 'low_stock') {
            $baseQuery->lowStock();
        } elseif ($statusFilter === 'out_of_stock') {
            $baseQuery->outOfStock();
        } else {
            $baseQuery->atOrBelowThreshold();
        }

        $summaryRow = (clone $baseQuery)
            ->toBase()
            ->selectRaw('COUNT(*) as total_alerting')
            ->selectRaw('COALESCE(SUM(CASE WHEN quantity > 0 AND quantity <= low_stock_threshold THEN 1 ELSE 0 END), 0) as low_stock_count')
            ->selectRaw('COALESCE(SUM(CASE WHEN quantity = 0 THEN 1 ELSE 0 END), 0) as out_of_stock_count')
            ->first();

        $products = (clone $baseQuery)
            ->with(['category:id,name', 'supplier:id,name,deleted_at'])
            ->orderBy('quantity')
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();

        return [
            'products' => $products,
            'summary' => [
                'total_alerting' => (int) ($summaryRow->total_alerting ?? 0),
                'low_stock_count' => (int) ($summaryRow->low_stock_count ?? 0),
                'out_of_stock_count' => (int) ($summaryRow->out_of_stock_count ?? 0),
            ],
        ];
    }

    /**
     * Build a filtered Product Eloquent query for reports and exports.
     *
     * @param  array<string, mixed>  $filters
     * @return Builder<Product>
     */
    public function inventoryQuery(array $filters): Builder
    {
        $query = Product::query();
        $this->applyProductFilters($query, $filters);

        return $query;
    }

    /**
     * Build a filtered StockTransaction Eloquent query for reports, ledger, and exports.
     *
     * @param  array<string, mixed>  $filters
     * @return Builder<StockTransaction>
     */
    public function transactionQuery(array $filters): Builder
    {
        $query = StockTransaction::query();
        $this->applyTransactionFilters($query, $filters);

        return $query;
    }

    /**
     * Build the Inventory Valuation Report dataset and category-level breakdown.
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     products: LengthAwarePaginator,
     *     category_breakdown: Collection<int, object>,
     *     summary: array{
     *         total_skus: int,
     *         in_stock_skus: int,
     *         zero_stock_skus: int,
     *         total_units: int,
     *         total_purchase_value: float,
     *         total_selling_value: float,
     *     },
     * }
     */
    public function getInventoryValuationReport(array $filters, int $perPage = 15): array
    {
        $data = $this->getInventoryValuationDataset($filters);

        $products = $data['query']
            ->with(['category:id,name', 'supplier:id,name,deleted_at'])
            ->orderByDesc(DB::raw('quantity * purchase_price'))
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();

        return [
            'products' => $products,
            'category_breakdown' => $data['category_breakdown'],
            'summary' => $data['summary'],
        ];
    }

    /**
     * Compute inventory valuation summary, category breakdown, and unpaginated product query.
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     query: Builder<Product>,
     *     category_breakdown: Collection<int, object>,
     *     summary: array{
     *         total_skus: int,
     *         in_stock_skus: int,
     *         zero_stock_skus: int,
     *         total_units: int,
     *         total_purchase_value: float,
     *         total_selling_value: float,
     *     },
     * }
     */
    public function getInventoryValuationDataset(array $filters): array
    {
        $baseQuery = Product::query();
        $this->applyProductFilters($baseQuery, $filters);

        if (($filters['stock_status'] ?? null) === 'in_stock') {
            $baseQuery->where('quantity', '>', 0);
        } elseif (($filters['stock_status'] ?? null) === 'out_of_stock') {
            $baseQuery->outOfStock();
        } elseif (($filters['stock_status'] ?? null) === 'low_stock') {
            $baseQuery->lowStock();
        }

        $summaryRow = (clone $baseQuery)
            ->toBase()
            ->selectRaw('COUNT(*) as total_skus')
            ->selectRaw('COALESCE(SUM(CASE WHEN quantity > 0 THEN 1 ELSE 0 END), 0) as in_stock_skus')
            ->selectRaw('COALESCE(SUM(CASE WHEN quantity = 0 THEN 1 ELSE 0 END), 0) as zero_stock_skus')
            ->selectRaw('COALESCE(SUM(quantity), 0) as total_units')
            ->selectRaw('COALESCE(SUM(quantity * purchase_price), 0) as total_purchase_value')
            ->selectRaw('COALESCE(SUM(quantity * selling_price), 0) as total_selling_value')
            ->first();

        $categoryBreakdown = (clone $baseQuery)
            ->toBase()
            ->join('categories', 'products.category_id', '=', 'categories.id')
            ->groupBy('categories.id', 'categories.name')
            ->select([
                'categories.id',
                'categories.name',
            ])
            ->selectRaw('COUNT(products.id) as sku_count')
            ->selectRaw('COALESCE(SUM(products.quantity), 0) as total_units')
            ->selectRaw('COALESCE(SUM(products.quantity * products.purchase_price), 0) as purchase_value')
            ->selectRaw('COALESCE(SUM(products.quantity * products.selling_price), 0) as selling_value')
            ->orderByDesc(DB::raw('COALESCE(SUM(products.quantity * products.purchase_price), 0)'))
            ->orderBy('categories.name')
            ->get()
            ->map(static function (object $row): object {
                $row->sku_count = (int) $row->sku_count;
                $row->total_units = (int) $row->total_units;
                $row->purchase_value = round((float) $row->purchase_value, 2);
                $row->selling_value = round((float) $row->selling_value, 2);

                return $row;
            });

        return [
            'query' => $baseQuery,
            'category_breakdown' => $categoryBreakdown,
            'summary' => [
                'total_skus' => (int) ($summaryRow->total_skus ?? 0),
                'in_stock_skus' => (int) ($summaryRow->in_stock_skus ?? 0),
                'zero_stock_skus' => (int) ($summaryRow->zero_stock_skus ?? 0),
                'total_units' => (int) ($summaryRow->total_units ?? 0),
                'total_purchase_value' => round((float) ($summaryRow->total_purchase_value ?? 0), 2),
                'total_selling_value' => round((float) ($summaryRow->total_selling_value ?? 0), 2),
            ],
        ];
    }

    /**
     * Apply product-level search, product, category, and supplier filters.
     *
     * @param  Builder<Product>  $query
     * @param  array<string, mixed>  $filters
     */
    private function applyProductFilters(Builder $query, array $filters): void
    {
        $query
            ->search($filters['search'] ?? null)
            ->when(
                isset($filters['product_id']) && $filters['product_id'] !== null,
                fn (Builder $builder) => $builder->where('products.id', (int) $filters['product_id'])
            )
            ->filterCategory($filters['category_id'] ?? null)
            ->filterSupplier($filters['supplier_id'] ?? null);
    }

    /**
     * Apply transaction-level date range, product, category, supplier, and movement type filters.
     *
     * @param  Builder<StockTransaction>  $query
     * @param  array<string, mixed>  $filters
     */
    private function applyTransactionFilters(Builder $query, array $filters): void
    {
        $timezone = (string) config('app.timezone', 'UTC');

        $query
            ->searchProduct($filters['search'] ?? null)
            ->filterType($filters['type'] ?? null)
            ->when(
                isset($filters['product_id']) && $filters['product_id'] !== null,
                fn (Builder $builder) => $builder->where('stock_transactions.product_id', (int) $filters['product_id'])
            )
            ->when(
                isset($filters['category_id']) && $filters['category_id'] !== null,
                fn (Builder $builder) => $builder->whereHas(
                    'product',
                    fn (Builder $productQuery) => $productQuery->withTrashed()->where('category_id', (int) $filters['category_id'])
                )
            )
            ->when(
                isset($filters['supplier_id']) && $filters['supplier_id'] !== null,
                function (Builder $builder) use ($filters): void {
                    $supplierId = (int) $filters['supplier_id'];

                    $builder->where(function (Builder $nested) use ($supplierId): void {
                        $nested->where('stock_transactions.supplier_id', $supplierId)
                            ->orWhere(function (Builder $fallback) use ($supplierId): void {
                                $fallback->whereNull('stock_transactions.supplier_id')
                                    ->whereHas(
                                        'product',
                                        fn (Builder $productQuery) => $productQuery->withTrashed()->where('supplier_id', $supplierId)
                                    );
                            });
                    });
                }
            );

        if (isset($filters['date_from']) && is_string($filters['date_from']) && $filters['date_from'] !== '') {
            $start = CarbonImmutable::parse($filters['date_from'], $timezone)->startOfDay();
            $query->where('stock_transactions.transaction_date', '>=', $start);
        }

        if (isset($filters['date_to']) && is_string($filters['date_to']) && $filters['date_to'] !== '') {
            $end = CarbonImmutable::parse($filters['date_to'], $timezone)->endOfDay();
            $query->where('stock_transactions.transaction_date', '<=', $end);
        }
    }
}
