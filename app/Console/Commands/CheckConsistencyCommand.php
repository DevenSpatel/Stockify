<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\StockTransaction;
use App\Models\Supplier;
use App\StockTransactionType;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

#[Signature('stockify:check-consistency
    {--json : Output the consistency audit report as JSON}')]
#[Description('Perform a read-only consistency audit across inventory balances, products, suppliers, and stock transactions')]
class CheckConsistencyCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $checks = [
            'ledger_mismatches' => $this->findLedgerMismatches(),
            'archived_products_with_stock' => $this->findArchivedProductsWithStock(),
            'invalid_compensating_links' => $this->findInvalidCompensatingLinks(),
            'non_positive_transaction_quantities' => $this->findNonPositiveTransactionQuantities(),
            'negative_prices_or_thresholds' => $this->findNegativePricesOrThresholds(),
            'missing_or_archived_suppliers' => $this->findMissingOrArchivedSuppliers(),
        ];

        $totalIssues = array_sum(array_map(
            static fn (array $items): int => count($items),
            $checks
        ));

        $summary = [
            'healthy' => $totalIssues === 0,
            'total_issues' => $totalIssues,
            'ledger_mismatches' => count($checks['ledger_mismatches']),
            'archived_products_with_stock' => count($checks['archived_products_with_stock']),
            'invalid_compensating_links' => count($checks['invalid_compensating_links']),
            'non_positive_transaction_quantities' => count($checks['non_positive_transaction_quantities']),
            'negative_prices_or_thresholds' => count($checks['negative_prices_or_thresholds']),
            'missing_or_archived_suppliers' => count($checks['missing_or_archived_suppliers']),
        ];

        if ((bool) $this->option('json')) {
            $timezone = (string) config('app.timezone', 'UTC');

            $payload = [
                'status' => $totalIssues === 0 ? 'ok' : 'issues_found',
                'read_only' => true,
                'checked_at' => CarbonImmutable::now($timezone)->toIso8601String(),
                'summary' => $summary,
                'checks' => $checks,
            ];

            $this->line(json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

            return $totalIssues === 0 ? self::SUCCESS : self::FAILURE;
        }

        $this->renderConsoleReport($checks, $summary);

        return $totalIssues === 0 ? self::SUCCESS : self::FAILURE;
    }

    /**
     * Detect discrepancies between product on-hand quantities and summed ledger movements.
     *
     * @return list<array{
     *     product_id: int,
     *     sku: ?string,
     *     name: ?string,
     *     archived: bool,
     *     recorded_quantity: ?int,
     *     ledger_balance: int,
     *     stock_in_total: int,
     *     stock_out_total: int,
     *     difference: ?int,
     * }>
     */
    private function findLedgerMismatches(): array
    {
        $ledgerByProduct = StockTransaction::query()
            ->toBase()
            ->select('product_id')
            ->selectRaw('COALESCE(SUM(CASE WHEN type = ? THEN quantity ELSE 0 END), 0) as stock_in_total', [StockTransactionType::StockIn->value])
            ->selectRaw('COALESCE(SUM(CASE WHEN type = ? THEN quantity ELSE 0 END), 0) as stock_out_total', [StockTransactionType::StockOut->value])
            ->groupBy('product_id')
            ->get()
            ->keyBy('product_id');

        $products = Product::withTrashed()
            ->orderBy('id')
            ->get(['id', 'sku', 'name', 'quantity', 'deleted_at']);

        $mismatches = [];

        foreach ($products as $product) {
            $ledgerRow = $ledgerByProduct->get($product->id);
            $stockInTotal = (int) ($ledgerRow->stock_in_total ?? 0);
            $stockOutTotal = (int) ($ledgerRow->stock_out_total ?? 0);
            $ledgerBalance = $stockInTotal - $stockOutTotal;
            $recordedQuantity = (int) $product->quantity;

            if ($recordedQuantity !== $ledgerBalance) {
                $mismatches[] = [
                    'product_id' => $product->id,
                    'sku' => (string) $product->sku,
                    'name' => (string) $product->name,
                    'archived' => $product->trashed(),
                    'recorded_quantity' => $recordedQuantity,
                    'ledger_balance' => $ledgerBalance,
                    'stock_in_total' => $stockInTotal,
                    'stock_out_total' => $stockOutTotal,
                    'difference' => $recordedQuantity - $ledgerBalance,
                ];
            }
        }

        $knownProductIds = $products->pluck('id')->all();

        foreach ($ledgerByProduct as $productId => $ledgerRow) {
            if (in_array((int) $productId, $knownProductIds, true)) {
                continue;
            }

            $stockInTotal = (int) $ledgerRow->stock_in_total;
            $stockOutTotal = (int) $ledgerRow->stock_out_total;

            $mismatches[] = [
                'product_id' => (int) $productId,
                'sku' => null,
                'name' => null,
                'archived' => false,
                'recorded_quantity' => null,
                'ledger_balance' => $stockInTotal - $stockOutTotal,
                'stock_in_total' => $stockInTotal,
                'stock_out_total' => $stockOutTotal,
                'difference' => null,
            ];
        }

        return $mismatches;
    }

    /**
     * Detect archived (soft-deleted) products that still hold stock on hand.
     *
     * @return list<array{
     *     product_id: int,
     *     sku: string,
     *     name: string,
     *     quantity: int,
     *     deleted_at: ?string,
     * }>
     */
    private function findArchivedProductsWithStock(): array
    {
        return Product::onlyTrashed()
            ->where('quantity', '>', 0)
            ->orderBy('id')
            ->get(['id', 'sku', 'name', 'quantity', 'deleted_at'])
            ->map(static fn (Product $product): array => [
                'product_id' => $product->id,
                'sku' => (string) $product->sku,
                'name' => (string) $product->name,
                'quantity' => (int) $product->quantity,
                'deleted_at' => $product->deleted_at?->toIso8601String(),
            ])
            ->values()
            ->all();
    }

    /**
     * Detect compensating stock transactions with broken, cross-product, self-referencing, or cyclic links.
     *
     * @return list<array{
     *     transaction_id: int,
     *     product_id: int,
     *     sku: ?string,
     *     product_name: ?string,
     *     corrected_transaction_id: int,
     *     corrected_product_id: ?int,
     *     reason: string,
     *     message: string,
     * }>
     */
    private function findInvalidCompensatingLinks(): array
    {
        /** @var Collection<int, StockTransaction> $compensating */
        $compensating = StockTransaction::query()
            ->whereNotNull('corrected_transaction_id')
            ->with([
                'product:id,sku,name,deleted_at',
                'correctedTransaction:id,product_id,corrected_transaction_id,type,quantity',
            ])
            ->orderBy('id')
            ->get();

        $correctionParents = [];
        foreach ($compensating as $transaction) {
            $correctionParents[(int) $transaction->id] = (int) $transaction->corrected_transaction_id;
        }

        $invalid = [];

        foreach ($compensating as $transaction) {
            $corrected = $transaction->correctedTransaction;
            $correctedId = (int) $transaction->corrected_transaction_id;
            $reason = null;
            $message = null;

            if ($correctedId === (int) $transaction->id) {
                $reason = 'self_reference';
                $message = "Transaction #{$transaction->id} references itself as its corrected transaction.";
            } elseif (! $corrected instanceof StockTransaction) {
                $reason = 'missing_target';
                $message = "Transaction #{$transaction->id} references missing transaction #{$correctedId}.";
            } elseif ((int) $transaction->product_id !== (int) $corrected->product_id) {
                $reason = 'product_mismatch';
                $message = "Transaction #{$transaction->id} (product #{$transaction->product_id}) references transaction #{$corrected->id} (product #{$corrected->product_id}).";
            } elseif ($this->hasCorrectionCycle((int) $transaction->id, $correctionParents)) {
                $reason = 'circular_reference';
                $message = "Transaction #{$transaction->id} participates in a circular compensating transaction chain.";
            }

            if ($reason !== null && $message !== null) {
                $invalid[] = [
                    'transaction_id' => $transaction->id,
                    'product_id' => (int) $transaction->product_id,
                    'sku' => $transaction->product?->sku,
                    'product_name' => $transaction->product?->name,
                    'corrected_transaction_id' => $correctedId,
                    'corrected_product_id' => $corrected instanceof StockTransaction ? (int) $corrected->product_id : null,
                    'reason' => $reason,
                    'message' => $message,
                ];
            }
        }

        return $invalid;
    }

    /**
     * Detect whether following corrected_transaction_id pointers from a transaction forms a cycle.
     *
     * @param  array<int, int>  $correctionParents
     */
    private function hasCorrectionCycle(int $startId, array $correctionParents): bool
    {
        $visited = [$startId => true];
        $current = $correctionParents[$startId] ?? null;

        while ($current !== null) {
            if (isset($visited[$current])) {
                return true;
            }

            $visited[$current] = true;
            $current = $correctionParents[$current] ?? null;
        }

        return false;
    }

    /**
     * Detect stock transactions with zero or negative quantities.
     *
     * @return list<array{
     *     transaction_id: int,
     *     product_id: int,
     *     sku: ?string,
     *     product_name: ?string,
     *     type: string,
     *     quantity: int,
     *     transaction_date: ?string,
     *     reference_number: ?string,
     * }>
     */
    private function findNonPositiveTransactionQuantities(): array
    {
        return StockTransaction::query()
            ->where('quantity', '<=', 0)
            ->with('product:id,sku,name,deleted_at')
            ->orderBy('id')
            ->get()
            ->map(static fn (StockTransaction $transaction): array => [
                'transaction_id' => $transaction->id,
                'product_id' => (int) $transaction->product_id,
                'sku' => $transaction->product?->sku,
                'product_name' => $transaction->product?->name,
                'type' => $transaction->type->value,
                'quantity' => (int) $transaction->quantity,
                'transaction_date' => $transaction->transaction_date?->toIso8601String(),
                'reference_number' => $transaction->reference_number,
            ])
            ->values()
            ->all();
    }

    /**
     * Detect products with negative purchase prices, selling prices, or low-stock thresholds.
     *
     * @return list<array{
     *     product_id: int,
     *     sku: string,
     *     name: string,
     *     archived: bool,
     *     purchase_price: float,
     *     selling_price: float,
     *     low_stock_threshold: int,
     *     issues: list<string>,
     * }>
     */
    private function findNegativePricesOrThresholds(): array
    {
        return Product::withTrashed()
            ->where(function (Builder $query): void {
                $query->where('purchase_price', '<', 0)
                    ->orWhere('selling_price', '<', 0)
                    ->orWhere('low_stock_threshold', '<', 0);
            })
            ->orderBy('id')
            ->get(['id', 'sku', 'name', 'purchase_price', 'selling_price', 'low_stock_threshold', 'deleted_at'])
            ->map(static function (Product $product): array {
                $issues = [];

                if ((float) $product->purchase_price < 0) {
                    $issues[] = 'negative_purchase_price';
                }

                if ((float) $product->selling_price < 0) {
                    $issues[] = 'negative_selling_price';
                }

                if ((int) $product->low_stock_threshold < 0) {
                    $issues[] = 'negative_low_stock_threshold';
                }

                return [
                    'product_id' => $product->id,
                    'sku' => (string) $product->sku,
                    'name' => (string) $product->name,
                    'archived' => $product->trashed(),
                    'purchase_price' => (float) $product->purchase_price,
                    'selling_price' => (float) $product->selling_price,
                    'low_stock_threshold' => (int) $product->low_stock_threshold,
                    'issues' => $issues,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Detect products with missing suppliers or active products referencing archived suppliers.
     *
     * @return list<array{
     *     product_id: int,
     *     sku: string,
     *     name: string,
     *     archived: bool,
     *     supplier_id: ?int,
     *     supplier_name: ?string,
     *     issue: string,
     * }>
     */
    private function findMissingOrArchivedSuppliers(): array
    {
        $products = Product::withTrashed()
            ->with('supplier:id,name,deleted_at')
            ->orderBy('id')
            ->get(['id', 'sku', 'name', 'supplier_id', 'deleted_at']);

        $issues = [];

        foreach ($products as $product) {
            $supplier = $product->supplier;

            if ($product->supplier_id === null || ! $supplier instanceof Supplier) {
                $issues[] = [
                    'product_id' => $product->id,
                    'sku' => (string) $product->sku,
                    'name' => (string) $product->name,
                    'archived' => $product->trashed(),
                    'supplier_id' => $product->supplier_id !== null ? (int) $product->supplier_id : null,
                    'supplier_name' => null,
                    'issue' => 'missing_supplier',
                ];

                continue;
            }

            if (! $product->trashed() && $supplier->trashed()) {
                $issues[] = [
                    'product_id' => $product->id,
                    'sku' => (string) $product->sku,
                    'name' => (string) $product->name,
                    'archived' => false,
                    'supplier_id' => $supplier->id,
                    'supplier_name' => (string) $supplier->name,
                    'issue' => 'archived_supplier',
                ];
            }
        }

        return $issues;
    }

    /**
     * Render formatted summary and detail tables to the console.
     *
     * @param  array{
     *     ledger_mismatches: list<array<string, mixed>>,
     *     archived_products_with_stock: list<array<string, mixed>>,
     *     invalid_compensating_links: list<array<string, mixed>>,
     *     non_positive_transaction_quantities: list<array<string, mixed>>,
     *     negative_prices_or_thresholds: list<array<string, mixed>>,
     *     missing_or_archived_suppliers: list<array<string, mixed>>,
     * }  $checks
     * @param  array{
     *     healthy: bool,
     *     total_issues: int,
     *     ledger_mismatches: int,
     *     archived_products_with_stock: int,
     *     invalid_compensating_links: int,
     *     non_positive_transaction_quantities: int,
     *     negative_prices_or_thresholds: int,
     *     missing_or_archived_suppliers: int,
     * }  $summary
     */
    private function renderConsoleReport(array $checks, array $summary): void
    {
        $this->components->info('Stockify Consistency Audit (Read-Only)');

        $checkLabels = [
            'ledger_mismatches' => 'Ledger / Balance Mismatches',
            'archived_products_with_stock' => 'Archived Products With Stock',
            'invalid_compensating_links' => 'Invalid Compensating Links',
            'non_positive_transaction_quantities' => 'Non-Positive Transaction Quantities',
            'negative_prices_or_thresholds' => 'Negative Prices or Thresholds',
            'missing_or_archived_suppliers' => 'Missing or Archived Suppliers',
        ];

        $summaryRows = [];
        foreach ($checkLabels as $key => $label) {
            $count = $summary[$key];
            $summaryRows[] = [
                $label,
                $count === 0 ? 'PASS' : 'FAIL',
                (string) $count,
            ];
        }

        $this->table(['Check', 'Status', 'Issues'], $summaryRows);

        if ($checks['ledger_mismatches'] !== []) {
            $this->newLine();
            $this->warn('Ledger / Balance Mismatches');
            $this->table(
                ['Product ID', 'SKU', 'Name', 'Archived', 'Recorded Qty', 'Ledger Net', 'Diff'],
                array_map(static fn (array $row): array => [
                    (string) $row['product_id'],
                    (string) ($row['sku'] ?? '—'),
                    (string) ($row['name'] ?? 'Missing Product'),
                    $row['archived'] ? 'Yes' : 'No',
                    $row['recorded_quantity'] !== null ? (string) $row['recorded_quantity'] : '—',
                    (string) $row['ledger_balance'],
                    $row['difference'] !== null ? (string) $row['difference'] : '—',
                ], $checks['ledger_mismatches'])
            );
        }

        if ($checks['archived_products_with_stock'] !== []) {
            $this->newLine();
            $this->warn('Archived Products With Stock');
            $this->table(
                ['Product ID', 'SKU', 'Name', 'Quantity', 'Archived At'],
                array_map(static fn (array $row): array => [
                    (string) $row['product_id'],
                    (string) $row['sku'],
                    (string) $row['name'],
                    (string) $row['quantity'],
                    (string) ($row['deleted_at'] ?? '—'),
                ], $checks['archived_products_with_stock'])
            );
        }

        if ($checks['invalid_compensating_links'] !== []) {
            $this->newLine();
            $this->warn('Invalid Compensating Transaction Links');
            $this->table(
                ['Transaction ID', 'Product', 'Corrected Txn ID', 'Reason', 'Details'],
                array_map(static fn (array $row): array => [
                    '#'.$row['transaction_id'],
                    $row['sku'] ? "{$row['product_name']} ({$row['sku']})" : 'Product #'.$row['product_id'],
                    '#'.$row['corrected_transaction_id'],
                    (string) $row['reason'],
                    (string) $row['message'],
                ], $checks['invalid_compensating_links'])
            );
        }

        if ($checks['non_positive_transaction_quantities'] !== []) {
            $this->newLine();
            $this->warn('Non-Positive Transaction Quantities');
            $this->table(
                ['Transaction ID', 'Product', 'Type', 'Quantity', 'Reference'],
                array_map(static fn (array $row): array => [
                    '#'.$row['transaction_id'],
                    $row['sku'] ? "{$row['product_name']} ({$row['sku']})" : 'Product #'.$row['product_id'],
                    (string) $row['type'],
                    (string) $row['quantity'],
                    (string) ($row['reference_number'] ?? '—'),
                ], $checks['non_positive_transaction_quantities'])
            );
        }

        if ($checks['negative_prices_or_thresholds'] !== []) {
            $this->newLine();
            $this->warn('Negative Prices or Thresholds');
            $this->table(
                ['Product ID', 'SKU', 'Name', 'Purchase Price', 'Selling Price', 'Threshold', 'Issues'],
                array_map(static fn (array $row): array => [
                    (string) $row['product_id'],
                    (string) $row['sku'],
                    (string) $row['name'],
                    number_format((float) $row['purchase_price'], 2),
                    number_format((float) $row['selling_price'], 2),
                    (string) $row['low_stock_threshold'],
                    implode(', ', $row['issues']),
                ], $checks['negative_prices_or_thresholds'])
            );
        }

        if ($checks['missing_or_archived_suppliers'] !== []) {
            $this->newLine();
            $this->warn('Missing or Archived Suppliers');
            $this->table(
                ['Product ID', 'SKU', 'Name', 'Archived', 'Supplier', 'Issue'],
                array_map(static fn (array $row): array => [
                    (string) $row['product_id'],
                    (string) $row['sku'],
                    (string) $row['name'],
                    $row['archived'] ? 'Yes' : 'No',
                    $row['supplier_name'] ? "{$row['supplier_name']} (#{$row['supplier_id']})" : '—',
                    (string) $row['issue'],
                ], $checks['missing_or_archived_suppliers'])
            );
        }

        $this->newLine();

        if ($summary['healthy']) {
            $this->components->info('All consistency checks passed. 0 issues detected.');
        } else {
            $this->components->error("Consistency audit failed with {$summary['total_issues']} issue(s) detected.");
        }
    }
}
