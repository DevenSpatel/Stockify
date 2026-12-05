<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSupplierRequest;
use App\Http\Requests\UpdateSupplierRequest;
use App\Models\Supplier;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SupplierController extends Controller
{
    /**
     * Display a paginated listing of suppliers with optional search.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $suppliers = Supplier::query()
            ->withCount('products')
            ->search($search)
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('suppliers.index', [
            'suppliers' => $suppliers,
            'search' => $search,
        ]);
    }

    /**
     * Show the form for creating a new supplier.
     */
    public function create(): View
    {
        return view('suppliers.create');
    }

    /**
     * Store a newly created supplier in storage.
     */
    public function store(StoreSupplierRequest $request): RedirectResponse
    {
        $supplier = Supplier::query()->create($request->validated());

        return redirect()
            ->route('suppliers.index')
            ->with('status', "Supplier \"{$supplier->name}\" created successfully.");
    }

    /**
     * Display the specified supplier and its supplied products.
     */
    public function show(Supplier $supplier): View
    {
        $supplier->loadCount('products');

        $products = $supplier->products()
            ->with('category')
            ->orderBy('name')
            ->paginate(10);

        return view('suppliers.show', [
            'supplier' => $supplier,
            'products' => $products,
        ]);
    }

    /**
     * Show the form for editing the specified supplier.
     */
    public function edit(Supplier $supplier): View
    {
        return view('suppliers.edit', [
            'supplier' => $supplier,
        ]);
    }

    /**
     * Update the specified supplier in storage.
     */
    public function update(UpdateSupplierRequest $request, Supplier $supplier): RedirectResponse
    {
        $supplier->update($request->validated());

        return redirect()
            ->route('suppliers.index')
            ->with('status', "Supplier \"{$supplier->name}\" updated successfully.");
    }

    /**
     * Remove the specified supplier if it has no associated products.
     */
    public function destroy(Supplier $supplier): RedirectResponse
    {
        $productCount = $supplier->products()->count();

        if ($productCount > 0) {
            return redirect()
                ->route('suppliers.index')
                ->with(
                    'error',
                    "Cannot delete supplier \"{$supplier->name}\" because it is associated with {$productCount} existing "
                    .Str::plural('product', $productCount)
                    .'. Reassign or remove those products first.'
                );
        }

        $name = $supplier->name;

        try {
            $supplier->delete();
        } catch (QueryException) {
            return redirect()
                ->route('suppliers.index')
                ->with(
                    'error',
                    "Cannot delete supplier \"{$name}\" because it is still referenced by existing products."
                );
        }

        return redirect()
            ->route('suppliers.index')
            ->with('status', "Supplier \"{$name}\" deleted successfully.");
    }
}
