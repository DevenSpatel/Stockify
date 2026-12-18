<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Services\Exports\CsvExportWriter;
use App\Services\Exports\TabularExportFormat;
use App\Services\Exports\XlsxExportWriter;
use App\StockTransactionType;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder as BaseQueryBuilder;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportExportService
{
    public function __construct(
        private readonly ReportService $reportService,
        private readonly CsvExportWriter $csvWriter,
        private readonly XlsxExportWriter $xlsxWriter,
    ) {}

    /**
     * Stream the filtered Inventory Report as CSV or Excel (.xlsx).
     *
     * @param  array<string, mixed>  $filters
     */
    public function exportInventory(array $filters, TabularExportFormat|string $format): StreamedResponse|BinaryFileResponse
    {
        $headings = [
            'SKU',
            'Product Name',
            'Category',
            'Supplier',
            'Quantity',
            'Low Stock Threshold',
            'Stock Status',
            'Purchase Price (INR)',
            'Selling Price (INR)',
            'Inventory Purchase Value (INR)',
            'Potential Selling Value (INR)',
            'Last Updated',
        ];

        $query = $this->reportService->inventoryQuery($filters)
            ->toBase()
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->leftJoin('suppliers', 'products.supplier_id', '=', 'suppliers.id')
            ->select([
                'products.sku',
                'products.name',
                'categories.name as category_name',
                'suppliers.name as supplier_name',
                'products.quantity',
                'products.low_stock_threshold',
                'products.purchase_price',
                'products.selling_price',
                'products.updated_at',
            ])
            ->orderBy('products.name');

        $timezone = (string) config('app.timezone', 'UTC');
        $dateSuffix = CarbonImmutable::now($timezone)->format('Ymd_His');

        return $this->exportTabularDataset(
            format: $format,
            filenameBase: 'stockify-inventory-report-'.$dateSuffix,
            sheetTitle: 'Inventory Report',
            headings: $headings,
            query: $query,
            rowMapper: function (object $row) use ($timezone): array {
                $quantity = (int) $row->quantity;
                $threshold = (int) $row->low_stock_threshold;
                $purchasePrice = round((float) $row->purchase_price, 2);
                $sellingPrice = round((float) $row->selling_price, 2);
                $purchaseValue = Product::calculateValue($quantity, $purchasePrice);
                $sellingValue = Product::calculateValue($quantity, $sellingPrice);
                $status = Product::resolveStockStatusLabel($quantity, $threshold);

                return [
                    ['type' => 'string', 'value' => (string) $row->sku],
                    ['type' => 'string', 'value' => (string) $row->name],
                    ['type' => 'string', 'value' => (string) ($row->category_name ?? '')],
                    ['type' => 'string', 'value' => (string) ($row->supplier_name ?? '')],
                    ['type' => 'int', 'value' => $quantity],
                    ['type' => 'int', 'value' => $threshold],
                    ['type' => 'string', 'value' => $status],
                    ['type' => 'currency', 'value' => $purchasePrice],
                    ['type' => 'currency', 'value' => $sellingPrice],
                    ['type' => 'currency', 'value' => $purchaseValue],
                    ['type' => 'currency', 'value' => $sellingValue],
                    ['type' => 'string', 'value' => $this->formatTimestamp($row->updated_at, $timezone)],
                ];
            }
        );
    }

    /**
     * Stream the filtered Stock In Report as CSV or Excel (.xlsx).
     *
     * @param  array<string, mixed>  $filters
     */
    public function exportStockIn(array $filters, TabularExportFormat|string $format): StreamedResponse|BinaryFileResponse
    {
        $filters['type'] = StockTransactionType::StockIn->value;

        $headings = [
            'Transaction ID',
            'Transaction Date',
            'Product Name',
            'SKU',
            'Category',
            'Supplier',
            'Quantity Received',
            'Reference Number',
            'Notes',
        ];

        $query = $this->buildTransactionExportQuery($filters);
        $timezone = (string) config('app.timezone', 'UTC');
        $dateSuffix = CarbonImmutable::now($timezone)->format('Ymd_His');

        return $this->exportTabularDataset(
            format: $format,
            filenameBase: 'stockify-stock-in-report-'.$dateSuffix,
            sheetTitle: 'Stock In Report',
            headings: $headings,
            query: $query,
            rowMapper: fn (object $row): array => [
                ['type' => 'int', 'value' => (int) $row->id],
                ['type' => 'string', 'value' => $this->formatTimestamp($row->transaction_date, $timezone)],
                ['type' => 'string', 'value' => (string) ($row->product_name ?? '')],
                ['type' => 'string', 'value' => (string) ($row->product_sku ?? '')],
                ['type' => 'string', 'value' => (string) ($row->category_name ?? '')],
                ['type' => 'string', 'value' => (string) ($row->supplier_name ?? '')],
                ['type' => 'int', 'value' => (int) $row->quantity],
                ['type' => 'string', 'value' => (string) ($row->reference_number ?? '')],
                ['type' => 'string', 'value' => (string) ($row->notes ?? '')],
            ]
        );
    }

    /**
     * Stream the filtered Stock Out Report as CSV or Excel (.xlsx).
     *
     * @param  array<string, mixed>  $filters
     */
    public function exportStockOut(array $filters, TabularExportFormat|string $format): StreamedResponse|BinaryFileResponse
    {
        $filters['type'] = StockTransactionType::StockOut->value;

        $headings = [
            'Transaction ID',
            'Transaction Date',
            'Product Name',
            'SKU',
            'Category',
            'Quantity Dispatched',
            'Reference Number',
            'Notes',
        ];

        $query = $this->buildTransactionExportQuery($filters);
        $timezone = (string) config('app.timezone', 'UTC');
        $dateSuffix = CarbonImmutable::now($timezone)->format('Ymd_His');

        return $this->exportTabularDataset(
            format: $format,
            filenameBase: 'stockify-stock-out-report-'.$dateSuffix,
            sheetTitle: 'Stock Out Report',
            headings: $headings,
            query: $query,
            rowMapper: fn (object $row): array => [
                ['type' => 'int', 'value' => (int) $row->id],
                ['type' => 'string', 'value' => $this->formatTimestamp($row->transaction_date, $timezone)],
                ['type' => 'string', 'value' => (string) ($row->product_name ?? '')],
                ['type' => 'string', 'value' => (string) ($row->product_sku ?? '')],
                ['type' => 'string', 'value' => (string) ($row->category_name ?? '')],
                ['type' => 'int', 'value' => (int) $row->quantity],
                ['type' => 'string', 'value' => (string) ($row->reference_number ?? '')],
                ['type' => 'string', 'value' => (string) ($row->notes ?? '')],
            ]
        );
    }

    /**
     * Stream the filtered Transaction History ledger as CSV or Excel (.xlsx).
     *
     * @param  array<string, mixed>  $filters
     */
    public function exportTransactionHistory(array $filters, TabularExportFormat|string $format): StreamedResponse|BinaryFileResponse
    {
        $headings = [
            'Transaction ID',
            'Transaction Date',
            'Product Name',
            'SKU',
            'Category',
            'Type',
            'Quantity',
            'Supplier',
            'Reference Number',
            'Compensates Transaction ID',
            'Notes',
        ];

        $query = $this->buildTransactionExportQuery($filters);
        $timezone = (string) config('app.timezone', 'UTC');
        $dateSuffix = CarbonImmutable::now($timezone)->format('Ymd_His');

        return $this->exportTabularDataset(
            format: $format,
            filenameBase: 'stockify-transaction-history-'.$dateSuffix,
            sheetTitle: 'Transaction History',
            headings: $headings,
            query: $query,
            rowMapper: function (object $row) use ($timezone): array {
                $typeLabel = StockTransactionType::tryFrom((string) $row->type)?->label() ?? (string) $row->type;
                $compensatesId = $row->corrected_transaction_id !== null
                    ? (int) $row->corrected_transaction_id
                    : '';

                return [
                    ['type' => 'int', 'value' => (int) $row->id],
                    ['type' => 'string', 'value' => $this->formatTimestamp($row->transaction_date, $timezone)],
                    ['type' => 'string', 'value' => (string) ($row->product_name ?? '')],
                    ['type' => 'string', 'value' => (string) ($row->product_sku ?? '')],
                    ['type' => 'string', 'value' => (string) ($row->category_name ?? '')],
                    ['type' => 'string', 'value' => $typeLabel],
                    ['type' => 'int', 'value' => (int) $row->quantity],
                    ['type' => 'string', 'value' => (string) ($row->supplier_name ?? '')],
                    ['type' => 'string', 'value' => (string) ($row->reference_number ?? '')],
                    ['type' => $compensatesId === '' ? 'string' : 'int', 'value' => $compensatesId],
                    ['type' => 'string', 'value' => (string) ($row->notes ?? '')],
                ];
            }
        );
    }

    /**
     * Generate and download the Inventory Valuation Report as a formatted PDF document.
     *
     * @param  array<string, mixed>  $filters
     */
    public function exportValuationPdf(array $filters): Response
    {
        $payload = $this->generateValuationPdfPayload($filters);

        return response($payload['contents'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$payload['filename'].'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Generate and store the Inventory Valuation PDF on the private filesystem disk.
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     disk: string,
     *     path: string,
     *     filename: string,
     *     size: int,
     * }
     */
    public function storeValuationPdf(array $filters, string $uuid, string $disk = 'local'): array
    {
        $payload = $this->generateValuationPdfPayload($filters);
        $path = 'exports/valuation/'.$uuid.'.pdf';

        $stored = Storage::disk($disk)->put($path, $payload['contents']);

        if (! $stored) {
            throw new RuntimeException("Failed to write valuation PDF export to disk [{$disk}] at [{$path}].");
        }

        return [
            'disk' => $disk,
            'path' => $path,
            'filename' => $payload['filename'],
            'size' => strlen($payload['contents']),
        ];
    }

    /**
     * Render the Inventory Valuation PDF payload using live valuation queries and filters.
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     filename: string,
     *     contents: string,
     * }
     */
    private function generateValuationPdfPayload(array $filters): array
    {
        $dataset = $this->reportService->getInventoryValuationDataset($filters);
        $timezone = (string) config('app.timezone', 'UTC');
        $generatedAt = CarbonImmutable::now($timezone);

        $products = $dataset['query']
            ->with(['category:id,name', 'supplier:id,name,deleted_at'])
            ->orderByPurchaseValueDesc()
            ->orderBy('name')
            ->get();

        $activeFilters = $this->resolveActiveFilterLabels($filters);
        $filename = 'stockify-inventory-valuation-'.$generatedAt->format('Ymd_His').'.pdf';

        $contents = Pdf::loadView('reports.pdf.valuation', [
            'products' => $products,
            'categoryBreakdown' => $dataset['category_breakdown'],
            'summary' => $dataset['summary'],
            'activeFilters' => $activeFilters,
            'generatedAt' => $generatedAt,
            'timezone' => $timezone,
        ])
            ->setPaper('a4', 'landscape')
            ->output();

        return [
            'filename' => $filename,
            'contents' => $contents,
        ];
    }

    /**
     * Build a streaming query for transaction reports and history exports.
     *
     * @param  array<string, mixed>  $filters
     */
    private function buildTransactionExportQuery(array $filters): BaseQueryBuilder
    {
        return $this->reportService->transactionQuery($filters)
            ->toBase()
            ->leftJoin('products', 'stock_transactions.product_id', '=', 'products.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->leftJoin('suppliers', 'stock_transactions.supplier_id', '=', 'suppliers.id')
            ->select([
                'stock_transactions.id',
                'stock_transactions.transaction_date',
                'stock_transactions.type',
                'stock_transactions.quantity',
                'stock_transactions.reference_number',
                'stock_transactions.corrected_transaction_id',
                'stock_transactions.notes',
                'products.name as product_name',
                'products.sku as product_sku',
                'categories.name as category_name',
                'suppliers.name as supplier_name',
            ])
            ->orderByDesc('stock_transactions.transaction_date')
            ->orderByDesc('stock_transactions.id');
    }

    /**
     * Stream a query dataset as either CSV or XLSX.
     *
     * @param  list<string>  $headings
     * @param  callable(object): list<array{type: 'string'|'int'|'currency', value: string|int|float}>  $rowMapper
     */
    private function exportTabularDataset(
        TabularExportFormat|string $format,
        string $filenameBase,
        string $sheetTitle,
        array $headings,
        BaseQueryBuilder $query,
        callable $rowMapper,
    ): StreamedResponse|BinaryFileResponse {
        return match (TabularExportFormat::resolve($format)) {
            TabularExportFormat::Xlsx => $this->xlsxWriter->download(
                $filenameBase.'.xlsx',
                $sheetTitle,
                $headings,
                $query,
                $rowMapper,
            ),
            TabularExportFormat::Csv => $this->csvWriter->stream(
                $filenameBase.'.csv',
                $headings,
                $query,
                $rowMapper,
            ),
        };
    }

    /**
     * Format a database timestamp string into the application timezone.
     */
    private function formatTimestamp(mixed $value, string $timezone): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        return CarbonImmutable::parse((string) $value, $timezone)->format('Y-m-d H:i:s');
    }

    /**
     * Build human-readable filter labels for the PDF report header and export history.
     *
     * @param  array<string, mixed>  $filters
     * @return list<string>
     */
    public function resolveActiveFilterLabels(array $filters): array
    {
        $labels = [];

        if (isset($filters['search']) && $filters['search'] !== '') {
            $labels[] = 'Search: "'.$filters['search'].'"';
        }

        if (isset($filters['product_id']) && $filters['product_id'] !== null) {
            $product = Product::withTrashed()->find((int) $filters['product_id'], ['id', 'name', 'sku']);
            if ($product instanceof Product) {
                $labels[] = "Product: {$product->name} ({$product->sku})";
            }
        }

        if (isset($filters['category_id']) && $filters['category_id'] !== null) {
            $category = Category::query()->find((int) $filters['category_id'], ['id', 'name']);
            if ($category instanceof Category) {
                $labels[] = "Category: {$category->name}";
            }
        }

        if (isset($filters['supplier_id']) && $filters['supplier_id'] !== null) {
            $supplier = Supplier::withTrashed()->find((int) $filters['supplier_id'], ['id', 'name']);
            if ($supplier instanceof Supplier) {
                $labels[] = "Supplier: {$supplier->name}";
            }
        }

        if (isset($filters['stock_status']) && $filters['stock_status'] !== '' && $filters['stock_status'] !== 'all') {
            $statusLabel = match ($filters['stock_status']) {
                'in_stock' => 'In Stock Only (> 0)',
                'low_stock' => 'Low Stock Only',
                'out_of_stock' => 'Zero Stock Only (0)',
                default => (string) $filters['stock_status'],
            };
            $labels[] = 'Stock Status: '.$statusLabel;
        }

        return $labels;
    }
}
