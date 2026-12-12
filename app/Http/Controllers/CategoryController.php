<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Models\Category;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CategoryController extends Controller
{
    /**
     * Display a paginated listing of categories with optional name search.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $categories = Category::query()
            ->withCount('products')
            ->search($search)
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('categories.index', [
            'categories' => $categories,
            'search' => $search,
        ]);
    }

    /**
     * Show the form for creating a new category.
     */
    public function create(): View
    {
        return view('categories.create');
    }

    /**
     * Store a newly created category in storage.
     */
    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        $category = Category::query()->create($request->validated());

        return redirect()
            ->route('categories.index')
            ->with('status', "Category \"{$category->name}\" created successfully.");
    }

    /**
     * Display the specified category and its associated products.
     */
    public function show(Category $category): View
    {
        $category->loadCount('products');

        $products = $category->products()
            ->with('supplier')
            ->orderBy('name')
            ->paginate(10);

        return view('categories.show', [
            'category' => $category,
            'products' => $products,
        ]);
    }

    /**
     * Show the form for editing the specified category.
     */
    public function edit(Category $category): View
    {
        return view('categories.edit', [
            'category' => $category,
        ]);
    }

    /**
     * Update the specified category in storage.
     */
    public function update(UpdateCategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update($request->validated());

        return redirect()
            ->route('categories.index')
            ->with('status', "Category \"{$category->name}\" updated successfully.");
    }

    /**
     * Remove the specified category if it has no associated products.
     */
    public function destroy(Category $category): RedirectResponse
    {
        $productCount = $category->products()->withTrashed()->count();

        if ($productCount > 0) {
            return redirect()
                ->route('categories.index')
                ->with(
                    'error',
                    "Cannot delete category \"{$category->name}\" because it is associated with {$productCount} existing "
                    .Str::plural('product', $productCount)
                    .'. Reassign or remove those products first.'
                );
        }

        $name = $category->name;

        try {
            $category->delete();
        } catch (QueryException) {
            return redirect()
                ->route('categories.index')
                ->with(
                    'error',
                    "Cannot delete category \"{$name}\" because it is still referenced by existing products."
                );
        }

        return redirect()
            ->route('categories.index')
            ->with('status', "Category \"{$name}\" deleted successfully.");
    }
}
