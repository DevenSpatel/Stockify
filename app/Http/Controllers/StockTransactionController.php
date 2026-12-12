<?php

namespace App\Http\Controllers;

use App\Http\Requests\StockTransactionFilterRequest;
use App\Models\StockTransaction;
use App\Services\ReportExportService;
use App\StockTransactionType;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StockTransactionController extends Controller
{
    public function __construct(
        private readonly ReportExportService $exportService,
    ) {}

    /**
     * Display a paginated inventory movement ledger with search, type, and date filters.
     */
    public function index(StockTransactionFilterRequest $request): View
    {
        $filters = $request->filters();

        $transactions = StockTransaction::query()
            ->with(['product:id,name,sku,quantity,deleted_at', 'supplier:id,name,deleted_at'])
            ->searchProduct($filters['search'])
            ->filterType($filters['type'])
            ->filterDateRange($filters['date_from'], $filters['date_to'])
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('stock-transactions.index', [
            'transactions' => $transactions,
            'search' => $filters['search'],
            'selectedType' => $filters['type'],
            'dateFrom' => $filters['date_from'],
            'dateTo' => $filters['date_to'],
            'filters' => $filters,
            'types' => StockTransactionType::cases(),
            'hasFilters' => $filters['search'] !== '' || $filters['type'] !== '' || $filters['date_from'] !== '' || $filters['date_to'] !== '',
        ]);
    }

    /**
     * Export the filtered Transaction History ledger as CSV or Excel (.xlsx).
     */
    public function export(StockTransactionFilterRequest $request): StreamedResponse|BinaryFileResponse
    {
        $format = strtolower(trim((string) $request->query('format', 'csv')));
        abort_unless(in_array($format, ['csv', 'xlsx'], true), 404);

        return $this->exportService->exportTransactionHistory($request->filters(), $format);
    }

    /**
     * Display full immutable details for a single stock transaction record.
     */
    public function show(StockTransaction $stockTransaction): View
    {
        $stockTransaction->load([
            'product:id,category_id,supplier_id,name,sku,quantity,deleted_at',
            'product.category:id,name',
            'product.supplier:id,name,deleted_at',
            'supplier:id,name,deleted_at',
            'correctedTransaction.product:id,name,sku,deleted_at',
            'compensatingTransactions.product:id,name,sku,deleted_at',
            'compensatingTransactions.supplier:id,name,deleted_at',
        ]);

        return view('stock-transactions.show', [
            'transaction' => $stockTransaction,
        ]);
    }
}
