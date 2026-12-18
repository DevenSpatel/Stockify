<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

#[Signature('stockify:low-stock-report
    {--status=all : Filter by stock status (all, low_stock, out_of_stock)}
    {--category= : Filter by category ID, slug, or name}
    {--supplier= : Filter by supplier ID or name}
    {--json : Output the report as JSON}
    {--fail-on-alerts : Exit with a failure status code when alerting products exist}')]
#[Description('Display active products that are low on stock or out of stock with reorder deficits')]
class LowStockReportCommand extends Command
{
    /**
     * Allowed status filter values.
     *
     * @var list<string>
     */
    private const ALLOWED_STATUSES = ['all', 'low_stock', 'out_of_stock'];

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $rawStatus = strtolower(trim((string) $this->option('status')));
        $status = $rawStatus === '' ? 'all' : $rawStatus;

        if (! in_array($status, self::ALLOWED_STATUSES, true)) {
            $message = sprintf(
                'Invalid --status value "%s". Allowed values: %s.',
                $status,
                implode(', ', self::ALLOWED_STATUSES)
            );

            if ((bool) $this->option('json')) {
                $this->line(json_encode(['error' => $message], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
            } else {
                $this->error($message);
            }

            return self::INVALID;
        }

        $categoryInput = trim((string) $this->option('category'));
        $supplierInput = trim((string) $this->option('supplier'));

        $query = Product::query();
        $this->applyStatusScope($query, $status);
        $this->applyCategoryFilter($query, $categoryInput);
        $this->applySupplierFilter($query, $supplierInput);

        /** @var Collection<int, Product> $products */
        $products = $query
            ->with(['category:id,name', 'supplier:id,name,deleted_at'])
            ->orderBy('quantity')
            ->orderBy('name')
            ->get();

        $rows = $this->formatProductRows($products);
        $summary = $this->buildSummary($products);

        $hasAlerts = $summary['total_alerting'] > 0;
        $exitCode = ((bool) $this->option('fail-on-alerts') && $hasAlerts)
            ? self::FAILURE
            : self::SUCCESS;

        if ((bool) $this->option('json')) {
            $timezone = (string) config('app.timezone', 'UTC');

            $payload = [
                'generated_at' => CarbonImmutable::now($timezone)->toIso8601String(),
                'filters' => [
                    'status' => $status,
                    'category' => $categoryInput !== '' ? $categoryInput : null,
                    'supplier' => $supplierInput !== '' ? $supplierInput : null,
                ],
                'summary' => $summary,
                'products' => $rows,
            ];

            $this->line(json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

            return $exitCode;
        }

        $this->renderConsoleReport($rows, $summary, $status, $categoryInput, $supplierInput, $exitCode);

        return $exitCode;
    }

    /**
     * Apply the requested stock alert status scope to the product query.
     *
     * @param  Builder<Product>  $query
     */
    private function applyStatusScope(Builder $query, string $status): void
    {
        match ($status) {
            'low_stock' => $query->lowStock(),
            'out_of_stock' => $query->outOfStock(),
            default => $query->atOrBelowThreshold(),
        };
    }

    /**
     * Apply category filter by numeric ID, slug, or case-insensitive name.
     *
     * @param  Builder<Product>  $query
     */
    private function applyCategoryFilter(Builder $query, string $categoryInput): void
    {
        if ($categoryInput === '') {
            return;
        }

        if (ctype_digit($categoryInput) && (int) $categoryInput > 0) {
            $query->filterCategory((int) $categoryInput);

            return;
        }

        $lower = mb_strtolower($categoryInput);
        $categoryId = Category::query()
            ->whereRaw('LOWER(slug) = ?', [$lower])
            ->orWhereRaw('LOWER(name) = ?', [$lower])
            ->value('id');

        if ($categoryId === null) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->filterCategory((int) $categoryId);
    }

    /**
     * Apply supplier filter by numeric ID or case-insensitive name/company name.
     *
     * @param  Builder<Product>  $query
     */
    private function applySupplierFilter(Builder $query, string $supplierInput): void
    {
        if ($supplierInput === '') {
            return;
        }

        if (ctype_digit($supplierInput) && (int) $supplierInput > 0) {
            $query->filterSupplier((int) $supplierInput);

            return;
        }

        $lower = mb_strtolower($supplierInput);
        $supplierIds = Supplier::withTrashed()
            ->where(function (Builder $builder) use ($lower): void {
                $builder->whereRaw('LOWER(name) = ?', [$lower])
                    ->orWhereRaw('LOWER(company_name) = ?', [$lower]);
            })
            ->pluck('id');

        if ($supplierIds->isEmpty()) {
            $query->whereRaw('1 = 0');

            return;
        }

        if ($supplierIds->count() === 1) {
            $query->filterSupplier((int) $supplierIds->first());

            return;
        }

        $query->whereIn('supplier_id', $supplierIds->all());
    }

    /**
     * Transform alerting products into structured report rows with reorder deficit.
     *
     * @param  Collection<int, Product>  $products
     * @return list<array{
     *     id: int,
     *     sku: string,
     *     name: string,
     *     supplier: ?string,
     *     supplier_id: ?int,
     *     supplier_archived: bool,
     *     category: ?string,
     *     category_id: int,
     *     current_stock: int,
     *     threshold: int,
     *     reorder_deficit: int,
     *     stock_status: string,
     *     stock_status_label: string,
     * }>
     */
    private function formatProductRows(Collection $products): array
    {
        return $products
            ->map(static function (Product $product): array {
                $currentStock = (int) $product->quantity;
                $threshold = (int) $product->low_stock_threshold;
                $deficit = max(0, $threshold - $currentStock);
                $isOutOfStock = $product->isOutOfStock();

                return [
                    'id' => $product->id,
                    'sku' => (string) $product->sku,
                    'name' => (string) $product->name,
                    'supplier' => $product->supplier?->name,
                    'supplier_id' => $product->supplier_id !== null ? (int) $product->supplier_id : null,
                    'supplier_archived' => $product->supplier?->trashed() ?? false,
                    'category' => $product->category?->name,
                    'category_id' => (int) $product->category_id,
                    'current_stock' => $currentStock,
                    'threshold' => $threshold,
                    'reorder_deficit' => $deficit,
                    'stock_status' => $isOutOfStock ? 'out_of_stock' : 'low_stock',
                    'stock_status_label' => $product->stockStatusLabel(),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Compute aggregate alert counts and total reorder deficit.
     *
     * @param  Collection<int, Product>  $products
     * @return array{
     *     total_alerting: int,
     *     low_stock_count: int,
     *     out_of_stock_count: int,
     *     total_reorder_deficit: int,
     * }
     */
    private function buildSummary(Collection $products): array
    {
        $lowStockCount = 0;
        $outOfStockCount = 0;
        $totalDeficit = 0;

        foreach ($products as $product) {
            if ($product->isOutOfStock()) {
                $outOfStockCount++;
            } elseif ($product->isLowStock()) {
                $lowStockCount++;
            }

            $totalDeficit += max(0, (int) $product->low_stock_threshold - (int) $product->quantity);
        }

        return [
            'total_alerting' => $products->count(),
            'low_stock_count' => $lowStockCount,
            'out_of_stock_count' => $outOfStockCount,
            'total_reorder_deficit' => $totalDeficit,
        ];
    }

    /**
     * Render formatted report table and summary metrics to the console.
     *
     * @param  list<array{
     *     id: int,
     *     sku: string,
     *     name: string,
     *     supplier: ?string,
     *     supplier_id: ?int,
     *     supplier_archived: bool,
     *     category: ?string,
     *     category_id: int,
     *     current_stock: int,
     *     threshold: int,
     *     reorder_deficit: int,
     *     stock_status: string,
     *     stock_status_label: string,
     * }>  $rows
     * @param  array{
     *     total_alerting: int,
     *     low_stock_count: int,
     *     out_of_stock_count: int,
     *     total_reorder_deficit: int,
     * }  $summary
     */
    private function renderConsoleReport(
        array $rows,
        array $summary,
        string $status,
        string $categoryInput,
        string $supplierInput,
        int $exitCode,
    ): void {
        $this->components->info('Stockify Low Stock Report');

        $filterParts = ["Status: {$status}"];
        if ($categoryInput !== '') {
            $filterParts[] = "Category: {$categoryInput}";
        }
        if ($supplierInput !== '') {
            $filterParts[] = "Supplier: {$supplierInput}";
        }
        $this->line('Filters: '.implode(' | ', $filterParts));
        $this->newLine();

        if ($rows === []) {
            $this->components->info('No alerting products found matching the selected criteria.');
        } else {
            $this->table(
                ['SKU', 'Name', 'Supplier', 'Category', 'Current Stock', 'Threshold', 'Reorder Deficit', 'Status'],
                array_map(static function (array $row): array {
                    $supplierDisplay = '—';
                    if ($row['supplier'] !== null) {
                        $supplierDisplay = $row['supplier_archived']
                            ? "{$row['supplier']} (Archived)"
                            : $row['supplier'];
                    }

                    return [
                        $row['sku'],
                        $row['name'],
                        $supplierDisplay,
                        $row['category'] ?? '—',
                        (string) $row['current_stock'],
                        (string) $row['threshold'],
                        (string) $row['reorder_deficit'],
                        $row['stock_status_label'],
                    ];
                }, $rows)
            );
        }

        $this->newLine();
        $this->table(
            ['Total Alerting', 'Low Stock', 'Out of Stock', 'Total Reorder Deficit'],
            [[
                (string) $summary['total_alerting'],
                (string) $summary['low_stock_count'],
                (string) $summary['out_of_stock_count'],
                (string) $summary['total_reorder_deficit'],
            ]]
        );

        if ($exitCode !== self::SUCCESS) {
            $this->components->error("Alerting inventory found ({$summary['total_alerting']} SKU(s)).");
        }
    }
}
