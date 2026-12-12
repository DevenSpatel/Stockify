<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\StockTransaction;
use App\Models\Supplier;
use App\Models\User;
use App\Services\DashboardAnalyticsService;
use App\Services\ReportService;
use App\Services\StockMovementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

test('archived products and suppliers are excluded from stock movement forms and rejected on submission', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create();

    $activeSupplier = Supplier::factory()->create(['name' => 'Active Sourcing']);
    $archivedSupplier = Supplier::factory()->create(['name' => 'Retired Sourcing']);
    $archivedSupplier->delete();

    $activeProduct = Product::factory()->create([
        'category_id' => $category->id,
        'supplier_id' => $activeSupplier->id,
        'name' => 'Active Copper Wire',
        'sku' => 'ACT-WIR-01',
        'quantity' => 15,
    ]);

    $archivedProduct = Product::factory()->create([
        'category_id' => $category->id,
        'supplier_id' => $activeSupplier->id,
        'name' => 'Retired Aluminum Rod',
        'sku' => 'RET-ROD-01',
        'quantity' => 0,
    ]);
    $archivedProduct->delete();

    // Dropdowns exclude archived records
    $this->actingAs($admin)
        ->get(route('stock-in.index'))
        ->assertOk()
        ->assertSee('Active Copper Wire')
        ->assertSee('Active Sourcing')
        ->assertDontSee('Retired Aluminum Rod')
        ->assertDontSee('Retired Sourcing');

    $this->actingAs($admin)
        ->get(route('stock-out.index'))
        ->assertOk()
        ->assertSee('Active Copper Wire')
        ->assertDontSee('Retired Aluminum Rod');

    // Manual POST to stock-in with archived product is rejected
    $this->actingAs($admin)
        ->from(route('stock-in.index'))
        ->post(route('stock-in.store'), [
            'product_id' => $archivedProduct->id,
            'supplier_id' => $activeSupplier->id,
            'quantity' => 5,
            'transaction_date' => '2026-12-10T10:00',
        ])
        ->assertRedirect(route('stock-in.index'))
        ->assertSessionHasErrors('product_id');

    // Manual POST to stock-in with archived supplier is rejected
    $this->actingAs($admin)
        ->from(route('stock-in.index'))
        ->post(route('stock-in.store'), [
            'product_id' => $activeProduct->id,
            'supplier_id' => $archivedSupplier->id,
            'quantity' => 5,
            'transaction_date' => '2026-12-10T10:00',
        ])
        ->assertRedirect(route('stock-in.index'))
        ->assertSessionHasErrors('supplier_id');

    // Manual POST to stock-out with archived product is rejected
    $this->actingAs($admin)
        ->from(route('stock-out.index'))
        ->post(route('stock-out.store'), [
            'product_id' => $archivedProduct->id,
            'quantity' => 2,
            'transaction_date' => '2026-12-10T10:00',
        ])
        ->assertRedirect(route('stock-out.index'))
        ->assertSessionHasErrors('product_id');

    // Direct service calls also reject archived product and archived supplier
    $service = app(StockMovementService::class);

    expect(fn () => $service->recordStockIn([
        'product_id' => $archivedProduct->id,
        'supplier_id' => $activeSupplier->id,
        'quantity' => 5,
        'transaction_date' => '2026-12-10T10:00',
    ]))->toThrow(ValidationException::class);

    expect(fn () => $service->recordStockIn([
        'product_id' => $activeProduct->id,
        'supplier_id' => $archivedSupplier->id,
        'quantity' => 5,
        'transaction_date' => '2026-12-10T10:00',
    ]))->toThrow(ValidationException::class);

    expect(StockTransaction::query()->count())->toBe(0)
        ->and($activeProduct->refresh()->quantity)->toBe(15)
        ->and($archivedProduct->refresh()->quantity)->toBe(0);
});

test('historical stock transactions preserve archived product and supplier relationships and searchability', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create(['name' => 'Valves']);
    $supplier = Supplier::factory()->create(['name' => 'Legacy Valve Co']);

    $product = Product::factory()->create([
        'category_id' => $category->id,
        'supplier_id' => $supplier->id,
        'name' => 'Bronze Gate Valve',
        'sku' => 'VLV-BRZ-99',
        'quantity' => 0,
    ]);

    $service = app(StockMovementService::class);
    $stockIn = $service->recordStockIn([
        'product_id' => $product->id,
        'supplier_id' => $supplier->id,
        'quantity' => 20,
        'reference_number' => 'PO-LEG-01',
        'transaction_date' => '2026-12-08 09:00:00',
    ]);
    $stockOut = $service->recordStockOut([
        'product_id' => $product->id,
        'quantity' => 20,
        'reference_number' => 'DSP-LEG-01',
        'transaction_date' => '2026-12-09 15:00:00',
    ]);

    // Archive both product and supplier
    $product->delete();
    $supplier->delete();

    // Relationships still resolve via withTrashed()
    expect($stockIn->refresh()->product?->name)->toBe('Bronze Gate Valve')
        ->and($stockIn->supplier?->name)->toBe('Legacy Valve Co')
        ->and($stockOut->refresh()->product?->sku)->toBe('VLV-BRZ-99');

    // Transaction history displays archived product & searches by archived SKU
    $this->actingAs($admin)
        ->get(route('stock-transactions.index', ['search' => 'VLV-BRZ-99']))
        ->assertOk()
        ->assertSee('Bronze Gate Valve')
        ->assertSee('VLV-BRZ-99')
        ->assertSee('PO-LEG-01')
        ->assertSee('DSP-LEG-01')
        ->assertSee('Archived');

    // Transaction detail page shows archived product and archived supplier intact
    $this->actingAs($admin)
        ->get(route('stock-transactions.show', $stockIn))
        ->assertOk()
        ->assertSee('Bronze Gate Valve')
        ->assertSee('Legacy Valve Co')
        ->assertSee('Archived')
        ->assertDontSee('Record Compensating Stock Out');
});

test('dashboard metrics and reports stay consistent across active catalog and historical movements', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create(['name' => 'Fasteners']);
    $activeSupplier = Supplier::factory()->create(['name' => 'Summit Fasteners']);
    $archivedSupplier = Supplier::factory()->create(['name' => 'Old Foundry']);

    $activeProduct = Product::factory()->create([
        'category_id' => $category->id,
        'supplier_id' => $activeSupplier->id,
        'name' => 'Hex Nut M12',
        'sku' => 'HEX-M12',
        'purchase_price' => 10.00,
        'selling_price' => 15.00,
        'quantity' => 10,
        'low_stock_threshold' => 5,
    ]);

    $archivedProduct = Product::factory()->create([
        'category_id' => $category->id,
        'supplier_id' => $archivedSupplier->id,
        'name' => 'Obsolete Rivet',
        'sku' => 'OBS-RVT-01',
        'purchase_price' => 5.00,
        'selling_price' => 8.00,
        'quantity' => 0,
        'low_stock_threshold' => 5,
    ]);

    $service = app(StockMovementService::class);
    $service->recordStockIn([
        'product_id' => $archivedProduct->id,
        'supplier_id' => $archivedSupplier->id,
        'quantity' => 12,
        'reference_number' => 'PO-OBS-12',
        'transaction_date' => now()->subDay()->format('Y-m-d H:i:s'),
    ]);
    $service->recordStockOut([
        'product_id' => $archivedProduct->id,
        'quantity' => 12,
        'reference_number' => 'DSP-OBS-12',
        'transaction_date' => now()->subHours(12)->format('Y-m-d H:i:s'),
    ]);

    $archivedProduct->delete();
    $archivedSupplier->delete();

    // Dashboard metrics count only active catalog & active suppliers
    $metrics = app(DashboardAnalyticsService::class)->getMetrics();

    expect($metrics['total_products'])->toBe(1)
        ->and($metrics['total_suppliers'])->toBe(1)
        ->and($metrics['total_units_in_stock'])->toBe(10)
        ->and($metrics['out_of_stock_products'])->toBe(0)
        ->and($metrics['total_purchase_value'])->toBe(100.0);

    // Dashboard page & movement analytics still show historical movements for archived product
    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Obsolete Rivet')
        ->assertSee('PO-OBS-12');

    // Active catalog reports exclude archived products
    $reportService = app(ReportService::class);
    $inventoryReport = $reportService->getInventoryReport([]);
    $lowStockReport = $reportService->getLowStockReport([]);

    expect($inventoryReport['summary']['total_skus'])->toBe(1)
        ->and($lowStockReport['summary']['total_alerting'])->toBe(0);

    // Historical movement reports include archived products & archived suppliers, even with category/supplier filters
    $stockInReport = $reportService->getStockInReport([
        'category_id' => $category->id,
        'supplier_id' => $archivedSupplier->id,
    ]);

    expect($stockInReport['summary']['total_transactions'])->toBe(1)
        ->and($stockInReport['summary']['total_quantity'])->toBe(12)
        ->and($stockInReport['transactions']->first()->product?->name)->toBe('Obsolete Rivet')
        ->and($stockInReport['transactions']->first()->supplier?->name)->toBe('Old Foundry');

    $this->actingAs($admin)
        ->get(route('reports.stock-in', ['supplier_id' => $archivedSupplier->id]))
        ->assertOk()
        ->assertSee('Obsolete Rivet')
        ->assertSee('Old Foundry')
        ->assertSee('PO-OBS-12');

    // Exports include archived product and supplier names in transaction history
    $exportResponse = $this->actingAs($admin)
        ->get(route('stock-transactions.export', ['format' => 'csv']));
    $exportResponse->assertOk();
    $csvContent = $exportResponse->streamedContent();

    expect($csvContent)->toContain('Obsolete Rivet')
        ->and($csvContent)->toContain('OBS-RVT-01')
        ->and($csvContent)->toContain('Old Foundry');
});

test('category with archived products cannot be deleted', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create(['name' => 'Legacy Category']);
    $product = Product::factory()->create([
        'category_id' => $category->id,
        'quantity' => 0,
    ]);
    $product->delete();

    $this->actingAs($admin)
        ->delete(route('categories.destroy', $category))
        ->assertRedirect(route('categories.index'))
        ->assertSessionHas('error');

    expect(Category::query()->find($category->id))->not->toBeNull();
});

test('archived supplier cannot be restored if another supplier took the same email', function () {
    $admin = User::factory()->admin()->create();
    $first = Supplier::factory()->create([
        'name' => 'First Vendor',
        'email' => 'shared@example.com',
    ]);
    $first->delete();

    // Even if another record were inserted directly with the same email, restore guards against collision
    Supplier::factory()->create([
        'name' => 'Second Vendor',
        'email' => 'shared@example.com',
    ]);

    $this->actingAs($admin)
        ->patch(route('suppliers.restore', $first))
        ->assertRedirect(route('suppliers.index'))
        ->assertSessionHas('error');

    expect(Supplier::withTrashed()->find($first->id)?->trashed())->toBeTrue();
});
