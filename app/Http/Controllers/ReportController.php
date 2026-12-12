<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReportFilterRequest;
use App\Services\ReportExportService;
use App\Services\ReportService;
use App\StockTransactionType;
use Illuminate\Http\Response;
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
     * Display the Inventory Valuation Report with methodology explanation.
     */
    public function valuation(ReportFilterRequest $request): View
    {
        $filters = $request->filters();
        $report = $this->reportService->getInventoryValuationReport($filters);
        $options = $this->reportService->getFilterOptions();

        return view('reports.valuation', [
            'products' => $report['products'],
            'categoryBreakdown' => $report['category_breakdown'],
            'summary' => $report['summary'],
            'filters' => $filters,
            'hasFilters' => $this->hasActiveFilters($filters, ['search', 'product_id', 'category_id', 'supplier_id', 'stock_status']),
            'productOptions' => $options['products'],
            'categories' => $options['categories'],
            'suppliers' => $options['suppliers'],
        ]);
    }

    /**
     * Export the filtered Inventory Report as CSV or Excel (.xlsx).
     */
    public function exportInventory(ReportFilterRequest $request): StreamedResponse|BinaryFileResponse
    {
        return $this->exportService->exportInventory(
            $request->filters(),
            $this->resolveExportFormat($request)
        );
    }

    /**
     * Export the filtered Stock In Report as CSV or Excel (.xlsx).
     */
    public function exportStockIn(ReportFilterRequest $request): StreamedResponse|BinaryFileResponse
    {
        return $this->exportService->exportStockIn(
            $request->filters(),
            $this->resolveExportFormat($request)
        );
    }

    /**
     * Export the filtered Stock Out Report as CSV or Excel (.xlsx).
     */
    public function exportStockOut(ReportFilterRequest $request): StreamedResponse|BinaryFileResponse
    {
        return $this->exportService->exportStockOut(
            $request->filters(),
            $this->resolveExportFormat($request)
        );
    }

    /**
     * Export the filtered Inventory Valuation Report as a PDF document.
     */
    public function exportValuation(ReportFilterRequest $request): Response
    {
        return $this->exportService->exportValuationPdf($request->filters());
    }

    /**
     * Resolve and validate the requested tabular export format.
     */
    private function resolveExportFormat(ReportFilterRequest $request): string
    {
        $format = strtolower(trim((string) $request->query('format', 'csv')));
        abort_unless(in_array($format, ['csv', 'xlsx'], true), 404);

        return $format;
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
