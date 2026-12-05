<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\StockTransaction;
use App\Models\Supplier;
use App\Models\User;
use App\Services\StockMovementService;
use App\StockTransactionType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

test('search queries escape sql like wildcards so percent and underscore match literally', function () {
    $admin = User::factory()->admin()->create();
    $catNormal = Category::factory()->create(['name' => 'Fasteners']);
    $catWildcard = Category::factory()->create(['name' => '100% Cotton Rags']);

    $supNormal = Supplier::factory()->create(['name' => 'Alpha Supply']);
    $supWildcard = Supplier::factory()->create(['name' => '50_Percent_Co']);

    Product::factory()->create([
        'category_id' => $catNormal->id,
        'supplier_id' => $supNormal->id,
        'name' => 'Standard Hex Bolt',
        'sku' => 'STD-001',
    ]);

    Product::factory()->create([
        'category_id' => $catWildcard->id,
        'supplier_id' => $supWildcard->id,
        'name' => '100% Pure Solvent',
        'sku' => 'SOL_100',
    ]);

    // Searching "%" in categories only matches the literal "%" category
    $this->actingAs($admin)
        ->get(route('categories.index', ['search' => '%']))
        ->assertOk()
        ->assertSee('100% Cotton Rags')
        ->assertDontSee('Fasteners');

    // Searching "_" in suppliers only matches literal "_" supplier
    $this->actingAs($admin)
        ->get(route('suppliers.index', ['search' => '_']))
        ->assertOk()
        ->assertSee('50_Percent_Co')
        ->assertDontSee('Alpha Supply');

    // Searching "%" in products only matches literal "%" product
    $this->actingAs($admin)
        ->get(route('products.index', ['search' => '%']))
        ->assertOk()
        ->assertSee('100% Pure Solvent')
        ->assertDontSee('Standard Hex Bolt');
});

test('transaction history validates inverted date ranges and invalid types cleanly', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('stock-transactions.index', [
            'date_from' => '2026-12-15',
            'date_to' => '2026-12-01',
        ]))
        ->assertRedirect(route('stock-transactions.index'))
        ->assertSessionHasErrors('date_to');

    $this->actingAs($admin)
        ->get(route('stock-transactions.index', [
            'type' => 'invalid_type',
        ]))
        ->assertRedirect(route('stock-transactions.index'))
        ->assertSessionHasErrors('type');
});

test('inventory reconciliation across interleaved movements never yields negative stock and rolls back on failure', function () {
    $supplier = Supplier::factory()->create();
    $product = Product::factory()->create([
        'supplier_id' => $supplier->id,
        'quantity' => 0,
    ]);

    $service = app(StockMovementService::class);

    $service->recordStockIn(['product_id' => $product->id, 'supplier_id' => $supplier->id, 'quantity' => 50, 'transaction_date' => '2026-12-01 08:00:00']);
    $service->recordStockOut(['product_id' => $product->id, 'quantity' => 20, 'transaction_date' => '2026-12-01 09:00:00']);
    $service->recordStockIn(['product_id' => $product->id, 'supplier_id' => $supplier->id, 'quantity' => 15, 'transaction_date' => '2026-12-02 10:00:00']);
    $service->recordStockOut(['product_id' => $product->id, 'quantity' => 45, 'transaction_date' => '2026-12-03 11:00:00']);

    // Competing stock-out against remaining 0 stock fails atomically
    expect(fn () => $service->recordStockOut([
        'product_id' => $product->id,
        'quantity' => 1,
        'transaction_date' => '2026-12-03 12:00:00',
    ]))->toThrow(ValidationException::class);

    $totalIn = (int) StockTransaction::query()
        ->where('product_id', $product->id)
        ->where('type', StockTransactionType::StockIn)
        ->sum('quantity');

    $totalOut = (int) StockTransaction::query()
        ->where('product_id', $product->id)
        ->where('type', StockTransactionType::StockOut)
        ->sum('quantity');

    expect($product->refresh()->quantity)->toBe(0)
        ->and($totalIn - $totalOut)->toBe(0)
        ->and(StockTransaction::query()->where('product_id', $product->id)->count())->toBe(4);
});

test('competing stock out dispatches cannot oversell remaining stock under row locking', function () {
    $product = Product::factory()->create(['quantity' => 10]);
    $service = app(StockMovementService::class);

    $first = $service->recordStockOut([
        'product_id' => $product->id,
        'quantity' => 7,
        'transaction_date' => '2026-12-05 10:00:00',
    ]);

    expect($first->quantity)->toBe(7)
        ->and($product->refresh()->quantity)->toBe(3);

    expect(fn () => $service->recordStockOut([
        'product_id' => $product->id,
        'quantity' => 5,
        'transaction_date' => '2026-12-05 10:00:01',
    ]))->toThrow(ValidationException::class);

    expect($product->refresh()->quantity)->toBe(3)
        ->and(StockTransaction::query()->where('product_id', $product->id)->count())->toBe(1);
});

test('non-integer decimal quantities on stock movements are rejected without modifying stock', function () {
    $admin = User::factory()->admin()->create();
    $supplier = Supplier::factory()->create();
    $product = Product::factory()->create([
        'supplier_id' => $supplier->id,
        'quantity' => 20,
    ]);

    $this->actingAs($admin)
        ->from(route('stock-in.index'))
        ->post(route('stock-in.store'), [
            'product_id' => $product->id,
            'supplier_id' => $supplier->id,
            'quantity' => '2.5',
            'transaction_date' => '2026-12-05T10:00',
        ])
        ->assertRedirect(route('stock-in.index'))
        ->assertSessionHasErrors('quantity');

    $this->actingAs($admin)
        ->from(route('stock-out.index'))
        ->post(route('stock-out.store'), [
            'product_id' => $product->id,
            'quantity' => '1.75',
            'transaction_date' => '2026-12-05T10:00',
        ])
        ->assertRedirect(route('stock-out.index'))
        ->assertSessionHasErrors('quantity');

    expect($product->refresh()->quantity)->toBe(20)
        ->and(StockTransaction::query()->count())->toBe(0);
});
