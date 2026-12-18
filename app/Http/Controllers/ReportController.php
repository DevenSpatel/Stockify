<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReportFilterRequest;
use App\Http\Requests\StoreValuationPdfExportRequest;
use App\Jobs\GenerateValuationPdfExportJob;
use App\Models\User;
use App\Models\ValuationExport;
use App\Services\Exports\TabularExportFormat;
use App\Services\ReportExportService;
use App\Services\ReportService;
use App\StockTransactionType;
use App\ValuationExportStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService,
        private readonly ReportExportService $exportService,
    ) {}

    /**
     * Display the Reports hub summarizing all operational inventory reports.
     */
    public function index(): View
    {
        return view('reports.index', [
            'summary' => $this->reportService->getReportsHubSummary(),
        ]);
    }

    /**
     * Display the Inventory Report with product, category, and supplier filters.
     */
    public function inventory(ReportFilterRequest $request): View
    {
        $filters = $request->filters();
        $report = $this->reportService->getInventoryReport($filters);
        $options = $this->reportService->getFilterOptions();

        return view('reports.inventory', [
            'products' => $report['products'],
            'summary' => $report['summary'],
            'filters' => $filters,
            'hasFilters' => $this->hasActiveFilters($filters, ['search', 'product_id', 'category_id', 'supplier_id']),
            'productOptions' => $options['products'],
            'categories' => $options['categories'],
            'suppliers' => $options['suppliers'],
        ]);
    }

    /**
     * Display the Stock In Report for incoming inventory receipts.
     */
    public function stockIn(ReportFilterRequest $request): View
    {
        $filters = $request->filters();
        $report = $this->reportService->getStockInReport($filters);
        $options = $this->reportService->getFilterOptions(includeArchived: true);

        return view('reports.stock-in', [
            'transactions' => $report['transactions'],
            'summary' => $report['summary'],
            'filters' => $filters,
            'hasFilters' => $this->hasActiveFilters($filters, ['search', 'date_from', 'date_to', 'product_id', 'category_id', 'supplier_id']),
            'productOptions' => $options['products'],
            'categories' => $options['categories'],
            'suppliers' => $options['suppliers'],
        ]);
    }

    /**
     * Display the Stock Out Report for outgoing inventory dispatches.
     */
    public function stockOut(ReportFilterRequest $request): View
    {
        $filters = $request->filters();
        $report = $this->reportService->getStockOutReport($filters);
        $options = $this->reportService->getFilterOptions(includeArchived: true);

        return view('reports.stock-out', [
            'transactions' => $report['transactions'],
            'summary' => $report['summary'],
            'filters' => $filters,
            'hasFilters' => $this->hasActiveFilters($filters, ['search', 'date_from', 'date_to', 'product_id', 'category_id', 'supplier_id']),
            'productOptions' => $options['products'],
            'categories' => $options['categories'],
            'suppliers' => $options['suppliers'],
        ]);
    }

    /**
     * Display the combined Stock Movement Report across Stock In and Stock Out activity.
     */
    public function stockMovement(ReportFilterRequest $request): View
    {
        $filters = $request->filters();
        $report = $this->reportService->getStockMovementReport($filters);
        $options = $this->reportService->getFilterOptions(includeArchived: true);

        return view('reports.stock-movement', [
            'transactions' => $report['transactions'],
            'summary' => $report['summary'],
            'filters' => $filters,
            'types' => StockTransactionType::cases(),
            'hasFilters' => $this->hasActiveFilters($filters, ['search', 'date_from', 'date_to', 'product_id', 'category_id', 'supplier_id', 'type']),
            'productOptions' => $options['products'],
            'categories' => $options['categories'],
            'suppliers' => $options['suppliers'],
        ]);
    }

    /**
     * Display the Low Stock Report for products at or below configured thresholds.
     */
    public function lowStock(ReportFilterRequest $request): View
    {
        $filters = $request->filters();
        $report = $this->reportService->getLowStockReport($filters);
        $options = $this->reportService->getFilterOptions();

        return view('reports.low-stock', [
            'products' => $report['products'],
            'summary' => $report['summary'],
            'filters' => $filters,
            'hasFilters' => $this->hasActiveFilters($filters, ['search', 'product_id', 'category_id', 'supplier_id', 'stock_status']),
            'productOptions' => $options['products'],
            'categories' => $options['categories'],
            'suppliers' => $options['suppliers'],
        ]);
    }

    /**
     * Display the Inventory Valuation Report with methodology explanation and queued PDF export status.
     */
    public function valuation(ReportFilterRequest $request): View
    {
        $filters = $request->filters();
        $report = $this->reportService->getInventoryValuationReport($filters);
        $options = $this->reportService->getFilterOptions();

        /** @var User $user */
        $user = $request->user();

        $valuationExports = ValuationExport::query()
            ->forUser($user)
            ->latest('id')
            ->limit(10)
            ->get()
            ->map(function (ValuationExport $export): ValuationExport {
                $export->setAttribute(
                    'filter_labels',
                    $this->exportService->resolveActiveFilterLabels($export->filters ?? [])
                );

                return $export;
            });

        return view('reports.valuation', [
            'products' => $report['products'],
            'categoryBreakdown' => $report['category_breakdown'],
            'summary' => $report['summary'],
            'filters' => $filters,
            'hasFilters' => $this->hasActiveFilters($filters, ['search', 'product_id', 'category_id', 'supplier_id', 'stock_status']),
            'productOptions' => $options['products'],
            'categories' => $options['categories'],
            'suppliers' => $options['suppliers'],
            'valuationExports' => $valuationExports,
        ]);
    }

    /**
     * Export the filtered Inventory Report as CSV or Excel (.xlsx).
     */
    public function exportInventory(ReportFilterRequest $request): StreamedResponse|BinaryFileResponse
    {
        return $this->exportService->exportInventory(
            $request->filters(),
            TabularExportFormat::fromRequest($request)
        );
    }

    /**
     * Export the filtered Stock In Report as CSV or Excel (.xlsx).
     */
    public function exportStockIn(ReportFilterRequest $request): StreamedResponse|BinaryFileResponse
    {
        return $this->exportService->exportStockIn(
            $request->filters(),
            TabularExportFormat::fromRequest($request)
        );
    }

    /**
     * Export the filtered Stock Out Report as CSV or Excel (.xlsx).
     */
    public function exportStockOut(ReportFilterRequest $request): StreamedResponse|BinaryFileResponse
    {
        return $this->exportService->exportStockOut(
            $request->filters(),
            TabularExportFormat::fromRequest($request)
        );
    }

    /**
     * Queue an asynchronous Inventory Valuation PDF export job for the authenticated administrator.
     */
    public function exportValuation(StoreValuationPdfExportRequest $request): RedirectResponse|JsonResponse
    {
        $filters = $request->filters();

        /** @var User $user */
        $user = $request->user();

        $valuationExport = ValuationExport::query()->create([
            'user_id' => $user->id,
            'status' => ValuationExportStatus::Pending,
            'filters' => $filters,
        ]);

        GenerateValuationPdfExportJob::dispatch($valuationExport->id);

        if ($request->expectsJson()) {
            return response()->json($this->serializeValuationExport($valuationExport), 202);
        }

        $queryParams = array_filter(
            $filters,
            static fn (mixed $value): bool => $value !== null && $value !== ''
        );

        return redirect()
            ->route('reports.valuation', $queryParams)
            ->with('status', 'Valuation PDF export queued. You can download the file from the export history below once processing finishes.')
            ->with('queued_valuation_export_uuid', $valuationExport->uuid);
    }

    /**
     * Return JSON status metadata for a queued valuation PDF export owned by the current administrator.
     */
    public function valuationExportStatus(Request $request, ValuationExport $valuationExport): JsonResponse
    {
        Gate::authorize('view', $valuationExport);

        return response()->json($this->serializeValuationExport($valuationExport));
    }

    /**
     * Stream a completed valuation PDF export from private storage to the owning administrator.
     */
    public function downloadValuationExport(Request $request, ValuationExport $valuationExport): StreamedResponse
    {
        Gate::authorize('download', $valuationExport);

        if (! $valuationExport->isCompleted() || $valuationExport->file_path === null) {
            abort(404, 'Valuation PDF export is not ready for download.');
        }

        $disk = $valuationExport->disk ?? 'local';

        if (! Storage::disk($disk)->exists($valuationExport->file_path)) {
            abort(404, 'Valuation PDF export file could not be found.');
        }

        return Storage::disk($disk)->download(
            $valuationExport->file_path,
            $valuationExport->file_name ?? 'stockify-inventory-valuation.pdf',
            [
                'Content-Type' => 'application/pdf',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    /**
     * Format a valuation export record into a safe JSON status payload.
     *
     * @return array{
     *     uuid: string,
     *     status: string,
     *     status_label: string,
     *     file_name: ?string,
     *     file_size: ?int,
     *     error_message: ?string,
     *     download_url: ?string,
     *     created_at: ?string,
     *     started_at: ?string,
     *     completed_at: ?string,
     *     failed_at: ?string,
     * }
     */
    private function serializeValuationExport(ValuationExport $export): array
    {
        $disk = $export->disk ?? 'local';
        $isDownloadable = $export->isCompleted()
            && $export->file_path !== null
            && Storage::disk($disk)->exists($export->file_path);

        return [
            'uuid' => (string) $export->uuid,
            'status' => $export->status->value,
            'status_label' => $export->status->label(),
            'file_name' => $export->file_name,
            'file_size' => $export->file_size,
            'error_message' => $export->error_message,
            'download_url' => $isDownloadable ? route('reports.valuation.exports.download', $export) : null,
            'created_at' => $export->created_at?->toIso8601String(),
            'started_at' => $export->started_at?->toIso8601String(),
            'completed_at' => $export->completed_at?->toIso8601String(),
            'failed_at' => $export->failed_at?->toIso8601String(),
        ];
    }

    /**
     * Determine whether any filter in the provided key list is active.
     *
     * @param  array<string, mixed>  $filters
     * @param  list<string>  $keys
     */
    private function hasActiveFilters(array $filters, array $keys): bool
    {
        foreach ($keys as $key) {
            if (($filters[$key] ?? null) !== null && $filters[$key] !== '' && $filters[$key] !== 'all') {
                return true;
            }
        }

        return false;
    }
}
