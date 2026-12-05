<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStockOutRequest;
use App\Models\StockTransaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockOutController extends StockMovementController
{
    /**
     * Display the Stock Out operational form.
     */
    public function index(Request $request): View
    {
        return view('stock-out.index', $this->buildMovementFormData($request));
    }

    /**
     * Store a new outbound stock movement and atomically decrease product inventory.
     */
    public function store(StoreStockOutRequest $request): RedirectResponse
    {
        return $this->executeMovementSubmission(
            $request,
            fn (): StockTransaction => $this->stockMovementService->recordStockOut($request->validated()),
            'Stock Out'
        );
    }
}
