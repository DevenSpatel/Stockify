<?php

namespace App\Http\Controllers;

use App\Http\Requests\DashboardFilterRequest;
use App\Services\DashboardAnalyticsService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardAnalyticsService $analyticsService,
    ) {}

    /**
     * Display the database-driven Stockify inventory overview dashboard.
     */
    public function index(DashboardFilterRequest $request): View
    {
        $range = $request->dateRange();
        $metrics = $this->analyticsService->getMetrics();
        $movementAnalytics = $this->analyticsService->getMovementAnalytics($range['from'], $range['to']);
        $lowStockProducts = $this->analyticsService->getLowStockProducts(8);
        $outOfStockProducts = $this->analyticsService->getOutOfStockProducts(5);
        $recentTransactions = $this->analyticsService->getRecentTransactions(8);

        return view('dashboard.index', [
            'metrics' => $metrics,
            'movementAnalytics' => $movementAnalytics,
            'lowStockProducts' => $lowStockProducts,
            'outOfStockProducts' => $outOfStockProducts,
            'recentTransactions' => $recentTransactions,
            'dateFrom' => $range['from']->format('Y-m-d'),
            'dateTo' => $range['to']->format('Y-m-d'),
            'isCustomRange' => $range['is_custom'],
        ]);
    }
}
