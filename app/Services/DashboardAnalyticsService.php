<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockTransaction;
use App\Models\Supplier;
use App\StockTransactionType;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;

class DashboardAnalyticsService
{
    /**
     * Compute real database-driven dashboard summary metrics and inventory valuation.
     *
     * @return array{
     *     total_products: int,
     *     total_categories: int,
     *     total_suppliers: int,
     *     total_units_in_stock: int,
     *     stock_in_today: int,
     *     stock_out_today: int,
     *     low_stock_products: int,
     *     out_of_stock_products: int,
     *     total_purchase_value: float,
     *     total_selling_value: float,
     * }
     */
    public function getMetrics(): array
    {
        $timezone = (string) config('app.timezone', 'UTC');
        $now = CarbonImmutable::now($timezone);
        $todayStart = $now->startOfDay();
        $todayEnd = $now->endOfDay();

        $catalogSummary = Product::catalogSummary();

        $todayStats = StockTransaction::query()
            ->toBase()
            ->whereBetween('transaction_date', [$todayStart, $todayEnd])
            ->selectRaw('COALESCE(SUM(CASE WHEN type = ? THEN quantity ELSE 0 END), 0) as stock_in_today', [StockTransactionType::StockIn->value])
            ->selectRaw('COALESCE(SUM(CASE WHEN type = ? THEN quantity ELSE 0 END), 0) as stock_out_today', [StockTransactionType::StockOut->value])
            ->first();

        return [
            'total_products' => $catalogSummary['total_products'],
            'total_categories' => Category::query()->count(),
            'total_suppliers' => Supplier::query()->count(),
            'total_units_in_stock' => $catalogSummary['total_units'],
            'stock_in_today' => (int) ($todayStats->stock_in_today ?? 0),
            'stock_out_today' => (int) ($todayStats->stock_out_today ?? 0),
            'low_stock_products' => $catalogSummary['low_stock_count'],
            'out_of_stock_products' => $catalogSummary['out_of_stock_count'],
            'total_purchase_value' => $catalogSummary['total_purchase_value'],
            'total_selling_value' => $catalogSummary['total_selling_value'],
        ];
    }

    /**
     * Retrieve low-stock products (non-zero quantity at or below threshold).
     *
     * @return Collection<int, Product>
     */
    public function getLowStockProducts(int $limit = 8): Collection
    {
        return Product::query()
            ->with(['category:id,name', 'supplier:id,name,deleted_at'])
            ->lowStock()
            ->orderBy('quantity')
            ->orderBy('name')
            ->limit($limit)
            ->get();
    }

    /**
     * Retrieve out-of-stock products (zero units on hand).
     *
     * @return Collection<int, Product>
     */
    public function getOutOfStockProducts(int $limit = 5): Collection
    {
        return Product::query()
            ->with(['category:id,name', 'supplier:id,name,deleted_at'])
            ->outOfStock()
            ->orderBy('name')
            ->limit($limit)
            ->get();
    }

    /**
     * Retrieve the latest stock transactions for dashboard activity overview.
     *
     * @return Collection<int, StockTransaction>
     */
    public function getRecentTransactions(int $limit = 8): Collection
    {
        return StockTransaction::query()
            ->with(['product:id,name,sku,deleted_at'])
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /**
     * Compute stock movement analytics for the requested inclusive date range.
     *
     * @return array{
     *     has_transactions: bool,
     *     comparison: array{
     *         total_in: int,
     *         total_out: int,
     *         net_change: int,
     *         count_in: int,
     *         count_out: int,
     *         total_transactions: int,
     *         in_share_percent: float,
     *         out_share_percent: float,
     *     },
     *     daily_series: list<array{
     *         date: string,
     *         label: string,
     *         stock_in: int,
     *         stock_out: int,
     *     }>,
     *     monthly_series: list<array{
     *         month: string,
     *         label: string,
     *         stock_in: int,
     *         stock_out: int,
     *         net: int,
     *     }>,
     *     product_summaries: SupportCollection<int, object>,
     * }
     */
    public function getMovementAnalytics(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $fromStart = $from->startOfDay();
        $toEnd = $to->endOfDay();

        $totals = StockTransaction::query()
            ->toBase()
            ->whereBetween('transaction_date', [$fromStart, $toEnd])
            ->selectRaw('COALESCE(SUM(CASE WHEN type = ? THEN quantity ELSE 0 END), 0) as total_in', [StockTransactionType::StockIn->value])
            ->selectRaw('COALESCE(SUM(CASE WHEN type = ? THEN quantity ELSE 0 END), 0) as total_out', [StockTransactionType::StockOut->value])
            ->selectRaw('SUM(CASE WHEN type = ? THEN 1 ELSE 0 END) as count_in', [StockTransactionType::StockIn->value])
            ->selectRaw('SUM(CASE WHEN type = ? THEN 1 ELSE 0 END) as count_out', [StockTransactionType::StockOut->value])
            ->first();

        $totalIn = (int) ($totals->total_in ?? 0);
        $totalOut = (int) ($totals->total_out ?? 0);
        $countIn = (int) ($totals->count_in ?? 0);
        $countOut = (int) ($totals->count_out ?? 0);
        $totalTransactions = $countIn + $countOut;
        $combinedVolume = $totalIn + $totalOut;

        $inShare = $combinedVolume > 0 ? round(($totalIn / $combinedVolume) * 100, 1) : 0.0;
        $outShare = $combinedVolume > 0 ? round(100.0 - $inShare, 1) : 0.0;

        $dailyMap = [];
        if ($totalTransactions > 0) {
            $dailyRows = StockTransaction::query()
                ->toBase()
                ->whereBetween('transaction_date', [$fromStart, $toEnd])
                ->selectRaw('DATE(transaction_date) as movement_day')
                ->selectRaw('type')
                ->selectRaw('COALESCE(SUM(quantity), 0) as total_quantity')
                ->groupBy('movement_day', 'type')
                ->orderBy('movement_day')
                ->get();

            foreach ($dailyRows as $row) {
                $dayKey = (string) $row->movement_day;
                $type = (string) $row->type;
                $dailyMap[$dayKey][$type] = (int) $row->total_quantity;
            }
        }

        $dailySeries = [];
        $cursor = $fromStart->startOfDay();
        $lastDay = $toEnd->startOfDay();

        while ($cursor->lte($lastDay)) {
            $dayKey = $cursor->format('Y-m-d');
            $dailySeries[] = [
                'date' => $dayKey,
                'label' => $cursor->format('M j'),
                'stock_in' => $dailyMap[$dayKey][StockTransactionType::StockIn->value] ?? 0,
                'stock_out' => $dailyMap[$dayKey][StockTransactionType::StockOut->value] ?? 0,
            ];
            $cursor = $cursor->addDay();
        }

        $monthlySeries = [];
        $productSummaries = collect();

        if ($totalTransactions > 0) {
            $driver = DB::connection()->getDriverName();
            $monthExpression = $driver === 'sqlite'
                ? "strftime('%Y-%m', transaction_date)"
                : "DATE_FORMAT(transaction_date, '%Y-%m')";

            $monthlyRows = StockTransaction::query()
                ->toBase()
                ->whereBetween('transaction_date', [$fromStart, $toEnd])
                ->selectRaw("{$monthExpression} as movement_month")
                ->selectRaw('type')
                ->selectRaw('COALESCE(SUM(quantity), 0) as total_quantity')
                ->groupBy('movement_month', 'type')
                ->orderBy('movement_month')
                ->get();

            $monthlyMap = [];
            foreach ($monthlyRows as $row) {
                $monthKey = (string) $row->movement_month;
                $type = (string) $row->type;
                $monthlyMap[$monthKey][$type] = (int) $row->total_quantity;
            }

            $monthCursor = $fromStart->startOfMonth();
            $lastMonth = $toEnd->startOfMonth();

            while ($monthCursor->lte($lastMonth)) {
                $monthKey = $monthCursor->format('Y-m');
                $monthIn = $monthlyMap[$monthKey][StockTransactionType::StockIn->value] ?? 0;
                $monthOut = $monthlyMap[$monthKey][StockTransactionType::StockOut->value] ?? 0;

                $monthlySeries[] = [
                    'month' => $monthKey,
                    'label' => $monthCursor->format('M Y'),
                    'stock_in' => $monthIn,
                    'stock_out' => $monthOut,
                    'net' => $monthIn - $monthOut,
                ];

                $monthCursor = $monthCursor->addMonth();
            }

            $productSummaries = StockTransaction::query()
                ->toBase()
                ->join('products', 'stock_transactions.product_id', '=', 'products.id')
                ->whereBetween('stock_transactions.transaction_date', [$fromStart, $toEnd])
                ->groupBy('products.id', 'products.name', 'products.sku', 'products.deleted_at')
                ->select([
                    'products.id',
                    'products.name',
                    'products.sku',
                    'products.deleted_at',
                ])
                ->selectRaw('COALESCE(SUM(CASE WHEN stock_transactions.type = ? THEN stock_transactions.quantity ELSE 0 END), 0) as stock_in_total', [StockTransactionType::StockIn->value])
                ->selectRaw('COALESCE(SUM(CASE WHEN stock_transactions.type = ? THEN stock_transactions.quantity ELSE 0 END), 0) as stock_out_total', [StockTransactionType::StockOut->value])
                ->selectRaw('COUNT(stock_transactions.id) as transaction_count')
                ->orderByRaw('COALESCE(SUM(stock_transactions.quantity), 0) DESC')
                ->orderBy('products.name')
                ->limit(8)
                ->get()
                ->map(static function (object $row): object {
                    $row->stock_in_total = (int) $row->stock_in_total;
                    $row->stock_out_total = (int) $row->stock_out_total;
                    $row->net_change = $row->stock_in_total - $row->stock_out_total;
                    $row->transaction_count = (int) $row->transaction_count;

                    return $row;
                });
        }

        return [
            'has_transactions' => $totalTransactions > 0,
            'comparison' => [
                'total_in' => $totalIn,
                'total_out' => $totalOut,
                'net_change' => $totalIn - $totalOut,
                'count_in' => $countIn,
                'count_out' => $countOut,
                'total_transactions' => $totalTransactions,
                'in_share_percent' => $inShare,
                'out_share_percent' => $outShare,
            ],
            'daily_series' => $dailySeries,
            'monthly_series' => $monthlySeries,
            'product_summaries' => $productSummaries,
        ];
    }
}
