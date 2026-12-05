<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProductController extends Controller
{
    /**
     * Display a paginated listing of products with search and category/supplier filters.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $rawCategoryId = $request->query('category_id');
        $rawSupplierId = $request->query('supplier_id');

        $selectedCategoryId = is_numeric($rawCategoryId) && (int) $rawCategoryId > 0
            ? (int) $rawCategoryId
            : null;

        $selectedSupplierId = is_numeric($rawSupplierId) && (int) $rawSupplierId > 0
            ? (int) $rawSupplierId
            : null;

        $products = Product::query()
            ->with(['category', 'supplier'])
            ->withCount('stockTransactions')
            ->search($search)
            ->filterCategory($selectedCategoryId)
            ->filterSupplier($selectedSupplierId)
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        $categories = Category::query()->orderBy('name')->get(['id', 'name']);
        $suppliers = Supplier::query()->orderBy('name')->get(['id', 'name']);

        return view('products.index', [
            'products' => $products,
            'categories' => $categories,
            'suppliers' => $suppliers,
            'search' => $search,
            'selectedCategoryId' => $selectedCategoryId,
            'selectedSupplierId' => $selectedSupplierId,
            'hasFilters' => $search !== '' || $selectedCategoryId !== null || $selectedSupplierId !== null,
        ]);
    }

    /**
     * Show the form for creating a new product.
     */
    public function create(): View
    {
        return view('products.create', [
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'suppliers' => Supplier::query()->orderBy('name')->get(['id', 'name']),
            'suggestedSku' => Product::generateUniqueSku(),
        ]);
    }

    /**
     * Store a newly created product in storage with zero initial stock.
     */
    public function store(StoreProductRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $validated['quantity'] = 0;
        $validated['low_stock_threshold'] = $validated['low_stock_threshold'] ?? Product::DEFAULT_LOW_STOCK_THRESHOLD;

        $product = Product::query()->create($validated);

        return redirect()
            ->route('products.index')
            ->with('status', "Product \"{$product->name}\" created successfully.");
    }

    /**
     * Display the specified product details.
     */
    public function show(Product $product): View
    {
        $product->load(['category', 'supplier'])
            ->loadCount('stockTransactions');

        $recentTransactions = $product->stockTransactions()
            ->with('supplier:id,name')
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        return view('products.show', [
            'product' => $product,
            'recentTransactions' => $recentTransactions,
        ]);
    }

    /**
     * Show the form for editing the specified product.
     */
    public function edit(Product $product): View
    {
        return view('products.edit', [
            'product' => $product,
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'suppliers' => Supplier::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    /**
     * Update the specified product without allowing direct quantity modifications.
     */
    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $validated = $request->validated();

        if (array_key_exists('low_stock_threshold', $validated) && $validated['low_stock_threshold'] === null) {
            $validated['low_stock_threshold'] = $product->low_stock_threshold ?? Product::DEFAULT_LOW_STOCK_THRESHOLD;
        }

        $product->update($validated);

        return redirect()
            ->route('products.index')
            ->with('status', "Product \"{$product->name}\" updated successfully.");
    }

    /**
     * Update only the reorder threshold for the specified product.
     */
    public function updateThreshold(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'low_stock_threshold' => ['required', 'integer', 'min:0', 'max:1000000'],
        ], [
            'low_stock_threshold.required' => 'Please enter a low stock threshold.',
            'low_stock_threshold.integer' => 'The low stock threshold must be a whole number.',
            'low_stock_threshold.min' => 'The low stock threshold cannot be negative.',
            'low_stock_threshold.max' => 'The low stock threshold exceeds the maximum allowed value.',
        ]);

        $product->update([
            'low_stock_threshold' => (int) $validated['low_stock_threshold'],
        ]);

        return redirect()
            ->route('products.show', $product)
            ->with('status', "Low stock threshold for \"{$product->name}\" updated to {$product->low_stock_threshold}.");
    }

    /**
     * Remove the specified product if it has no recorded stock transactions.
     */
    public function destroy(Product $product): RedirectResponse
    {
        $transactionCount = $product->stockTransactions()->count();

        if ($transactionCount > 0) {
            return redirect()
                ->route('products.index')
                ->with(
                    'error',
                    "Cannot delete product \"{$product->name}\" because it has {$transactionCount} recorded stock "
                    .Str::plural('transaction', $transactionCount)
                    .'. Stock history must be preserved.'
                );
        }

        $name = $product->name;

        try {
            $product->delete();
        } catch (QueryException) {
            return redirect()
                ->route('products.index')
                ->with(
                    'error',
                    "Cannot delete product \"{$name}\" because it is still referenced by existing stock transactions."
                );
        }

        return redirect()
            ->route('products.index')
            ->with('status', "Product \"{$name}\" deleted successfully.");
    }
}
