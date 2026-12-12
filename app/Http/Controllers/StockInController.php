<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStockInRequest;
use App\Models\StockTransaction;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockInController extends StockMovementController
{
    /**
     * Display the Stock In operational form.
     */
    public function index(Request $request): View
    {
        $data = $this->buildMovementFormData($request);
        $suppliers = Supplier::query()->orderBy('name')->get(['id', 'name']);

        $selectedSupplierId = null;

        if ($data['selectedProductId'] !== null) {
            $selectedProduct = $data['products']->firstWhere('id', $data['selectedProductId']);

            if ($selectedProduct?->supplier && ! $selectedProduct->supplier->trashed()) {
                $selectedSupplierId = $selectedProduct->supplier_id;
            }
        }

        return view('stock-in.index', array_merge($data, [
            'suppliers' => $suppliers,
            'selectedSupplierId' => $selectedSupplierId,
        ]));
    }

    /**
     * Store a new inbound stock movement and atomically increase product inventory.
     */
    public function store(StoreStockInRequest $request): RedirectResponse
    {
        return $this->executeMovementSubmission(
            $request,
            fn (): StockTransaction => $this->stockMovementService->recordStockIn($request->validated()),
            'Stock In'
        );
    }
}
