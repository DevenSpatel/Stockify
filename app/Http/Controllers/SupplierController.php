<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSupplierRequest;
use App\Http\Requests\UpdateSupplierRequest;
use App\Models\Supplier;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupplierController extends Controller
{
    /**
     * Display a paginated listing of suppliers with optional search.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $rawStatus = strtolower(trim((string) $request->query('status', 'all')));
        $selectedStatus = in_array($rawStatus, ['all', 'active', 'archived'], true)
            ? $rawStatus
            : 'all';

        $suppliers = Supplier::query()
            ->filterArchiveStatus($selectedStatus)
            ->withCount('products')
            ->search($search)
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('suppliers.index', [
            'suppliers' => $suppliers,
            'search' => $search,
            'selectedStatus' => $selectedStatus,
            'hasFilters' => $search !== '' || $selectedStatus !== 'all',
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
     * Archive (soft-delete) the specified supplier while preserving historical links.
     */
    public function destroy(Supplier $supplier): RedirectResponse
    {
        $name = $supplier->name;

        try {
            $supplier->delete();
        } catch (QueryException) {
            return redirect()
                ->route('suppliers.index')
                ->with(
                    'error',
                    "Unable to archive supplier \"{$name}\"."
                );
        }

        return redirect()
            ->route('suppliers.index')
            ->with('status', "Supplier \"{$name}\" archived successfully.");
    }

    /**
     * Restore a previously archived supplier back into the active directory.
     */
    public function restore(Supplier $supplier): RedirectResponse
    {
        if (! $supplier->trashed()) {
            return redirect()
                ->route('suppliers.index')
                ->with('status', "Supplier \"{$supplier->name}\" is already active.");
        }

        $duplicateEmail = filled($supplier->email) && Supplier::withTrashed()
            ->whereKeyNot($supplier->id)
            ->whereRaw('LOWER(email) = ?', [mb_strtolower((string) $supplier->email)])
            ->exists();

        if ($duplicateEmail) {
            return redirect()
                ->route('suppliers.index')
                ->with(
                    'error',
                    "Cannot restore supplier \"{$supplier->name}\" because another supplier already uses email \"{$supplier->email}\"."
                );
        }

        $duplicateRecord = Supplier::withTrashed()
            ->whereKeyNot($supplier->id)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($supplier->name)])
            ->when(
                filled($supplier->company_name),
                fn ($query) => $query->whereRaw('LOWER(company_name) = ?', [mb_strtolower((string) $supplier->company_name)]),
                fn ($query) => $query->where(function ($subQuery): void {
                    $subQuery->whereNull('company_name')->orWhere('company_name', '');
                })
            )
            ->exists();

        if ($duplicateRecord) {
            return redirect()
                ->route('suppliers.index')
                ->with(
                    'error',
                    "Cannot restore supplier \"{$supplier->name}\" because another supplier with the same name and company already exists."
                );
        }

        $supplier->restore();

        return redirect()
            ->route('suppliers.index')
            ->with('status', "Supplier \"{$supplier->name}\" restored successfully.");
    }
}
