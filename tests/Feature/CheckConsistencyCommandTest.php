<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\StockTransaction;
use App\Models\Supplier;
use App\Services\StockMovementService;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('check-consistency passes with exit code 0 when inventory and ledger data are consistent', function () {
    $category = Category::factory()->create(['name' => 'Fasteners']);
    $activeSupplier = Supplier::factory()->create(['name' => 'Acme Supply']);
    $archivedSupplier = Supplier::factory()->create(['name' => 'Legacy Supply']);

    $product = Product::factory()->create([
        'category_id' => $category->id,
        'supplier_id' => $activeSupplier->id,
        'name' => 'Hex Bolt M10',
        'sku' => 'HEX-M10-OK',
        'quantity' => 0,
        'purchase_price' => 10.00,
        'selling_price' => 18.00,
        'low_stock_threshold' => 5,
    ]);

    $service = app(StockMovementService::class);

    $stockIn = $service->recordStockIn([
        'product_id' => $product->id,
        'supplier_id' => $activeSupplier->id,
        'quantity' => 25,
        'reference_number' => 'PO-OK-01',
        'transaction_date' => '2026-12-01 09:00:00',
    ]);

    $service->recordStockOut([
        'product_id' => $product->id,
        'quantity' => 5,
        'corrected_transaction_id' => $stockIn->id,
        'reference_number' => 'CORR-OK-01',
        'transaction_date' => '2026-12-02 10:00:00',
        'notes' => 'Returned 5 damaged units.',
    ]);

    // Archived product with 0 stock and archived supplier is valid historical state
    $archivedProduct = Product::factory()->create([
        'category_id' => $category->id,
        'supplier_id' => $archivedSupplier->id,
        'name' => 'Retired Washer',
        'sku' => 'RET-WSH-01',
        'quantity' => 0,
    ]);
    $archivedProduct->delete();
    $archivedSupplier->delete();

    Model::preventLazyLoading();

    try {
        $this->artisan('stockify:check-consistency')
            ->expectsOutputToContain('Stockify Consistency Audit (Read-Only)')
            ->expectsOutputToContain('PASS')
            ->expectsOutputToContain('All consistency checks passed. 0 issues detected.')
            ->assertExitCode(Command::SUCCESS);

        $exitCode = Artisan::call('stockify:check-consistency', ['--json' => true]);
        $decoded = json_decode(Artisan::output(), true, 512, JSON_THROW_ON_ERROR);
    } finally {
        Model::preventLazyLoading(false);
    }

    expect($exitCode)->toBe(Command::SUCCESS)
        ->and($decoded['status'])->toBe('ok')
        ->and($decoded['read_only'])->toBeTrue()
        ->and($decoded['summary']['healthy'])->toBeTrue()
        ->and($decoded['summary']['total_issues'])->toBe(0)
        ->and($decoded['checks']['ledger_mismatches'])->toBeEmpty()
        ->and($decoded['checks']['archived_products_with_stock'])->toBeEmpty()
        ->and($decoded['checks']['invalid_compensating_links'])->toBeEmpty()
        ->and($decoded['checks']['non_positive_transaction_quantities'])->toBeEmpty()
        ->and($decoded['checks']['negative_prices_or_thresholds'])->toBeEmpty()
        ->and($decoded['checks']['missing_or_archived_suppliers'])->toBeEmpty();
});

test('check-consistency detects all six integrity issue categories without modifying data', function () {
    $category = Category::factory()->create(['name' => 'Electrical']);
    $activeSupplier = Supplier::factory()->create(['name' => 'Active Volt']);
    $archivedSupplier = Supplier::factory()->create(['name' => 'Retired Volt']);

    // 1. Ledger/balance mismatch: quantity is 25, ledger net is 10
    $mismatchProduct = Product::factory()->create([
        'category_id' => $category->id,
        'supplier_id' => $activeSupplier->id,
        'name' => 'Copper Busbar',
        'sku' => 'MIS-001',
        'quantity' => 25,
    ]);
    $baseStockIn = StockTransaction::factory()->stockIn()->create([
        'product_id' => $mismatchProduct->id,
        'supplier_id' => $activeSupplier->id,
        'quantity' => 10,
    ]);

    // 2. Archived product still holding stock (with matching transaction to isolate this check)
    $archivedWithStock = Product::factory()->create([
        'category_id' => $category->id,
        'supplier_id' => $activeSupplier->id,
        'name' => 'Archived Breaker',
        'sku' => 'ARC-002',
        'quantity' => 8,
    ]);
    StockTransaction::factory()->stockIn()->create([
        'product_id' => $archivedWithStock->id,
        'supplier_id' => $activeSupplier->id,
        'quantity' => 8,
    ]);
    $archivedWithStock->delete();

    // 3. Invalid compensating transaction links (cross-product mismatch & self-reference)
    $crossProduct = Product::factory()->create([
        'category_id' => $category->id,
        'supplier_id' => $activeSupplier->id,
        'name' => 'Panel Meter',
        'sku' => 'CMP-003',
        'quantity' => 0,
    ]);
    $crossProductIn = StockTransaction::factory()->stockIn()->create([
        'product_id' => $crossProduct->id,
        'supplier_id' => $activeSupplier->id,
        'quantity' => 5,
    ]);
    $invalidCrossLink = StockTransaction::factory()->stockOut()->create([
        'product_id' => $crossProduct->id,
        'corrected_transaction_id' => $baseStockIn->id, // belongs to $mismatchProduct
        'quantity' => 5,
    ]);
    DB::table('stock_transactions')
        ->where('id', $crossProductIn->id)
        ->update(['corrected_transaction_id' => $crossProductIn->id]);

    // 4. Non-positive transaction quantity (inserted directly to bypass model saving guard)
    $zeroQtyProduct = Product::factory()->create([
        'category_id' => $category->id,
        'supplier_id' => $activeSupplier->id,
        'name' => 'Terminal Block',
        'sku' => 'ZRO-004',
        'quantity' => 0,
    ]);
    $zeroTxnId = DB::table('stock_transactions')->insertGetId([
        'product_id' => $zeroQtyProduct->id,
        'supplier_id' => $activeSupplier->id,
        'corrected_transaction_id' => null,
        'type' => 'stock_in',
        'quantity' => 0,
        'reference_number' => 'ZERO-TXN-01',
        'transaction_date' => '2026-12-05 12:00:00',
        'notes' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // 5. Negative prices (bypass model saving guard via query builder)
    $negativePriceProduct = Product::factory()->create([
        'category_id' => $category->id,
        'supplier_id' => $activeSupplier->id,
        'name' => 'Faulty Relay',
        'sku' => 'NEG-005',
        'quantity' => 0,
    ]);
    DB::table('products')
        ->where('id', $negativePriceProduct->id)
        ->update([
            'purchase_price' => -12.50,
            'selling_price' => -3.00,
        ]);

    // 6. Missing supplier & archived supplier on active products
    $missingSupplierProduct = Product::factory()->create([
        'category_id' => $category->id,
        'supplier_id' => null,
        'name' => 'Orphan Cable',
        'sku' => 'SUP-MISS-06',
        'quantity' => 0,
    ]);

    $archivedSupplierProduct = Product::factory()->create([
        'category_id' => $category->id,
        'supplier_id' => $archivedSupplier->id,
        'name' => 'Legacy Switch',
        'sku' => 'SUP-ARCH-07',
        'quantity' => 0,
    ]);
    $archivedSupplier->delete();

    Model::preventLazyLoading();

    try {
        $this->artisan('stockify:check-consistency')
            ->expectsOutputToContain('FAIL')
            ->expectsOutputToContain('MIS-001')
            ->expectsOutputToContain('ARC-002')
            ->expectsOutputToContain('CMP-003')
            ->expectsOutputToContain('ZERO-TXN-01')
            ->expectsOutputToContain('NEG-005')
            ->expectsOutputToContain('SUP-MISS-06')
            ->expectsOutputToContain('SUP-ARCH-07')
            ->expectsOutputToContain('Consistency audit failed')
            ->assertExitCode(Command::FAILURE);

        $exitCode = Artisan::call('stockify:check-consistency', ['--json' => true]);
        $decoded = json_decode(Artisan::output(), true, 512, JSON_THROW_ON_ERROR);
    } finally {
        Model::preventLazyLoading(false);
    }

    expect($exitCode)->toBe(Command::FAILURE)
        ->and($decoded['status'])->toBe('issues_found')
        ->and($decoded['read_only'])->toBeTrue()
        ->and($decoded['summary']['healthy'])->toBeFalse()
        ->and($decoded['summary']['ledger_mismatches'])->toBe(1)
        ->and($decoded['summary']['archived_products_with_stock'])->toBe(1)
        ->and($decoded['summary']['invalid_compensating_links'])->toBe(2)
        ->and($decoded['summary']['non_positive_transaction_quantities'])->toBe(1)
        ->and($decoded['summary']['negative_prices_or_thresholds'])->toBe(1)
        ->and($decoded['summary']['missing_or_archived_suppliers'])->toBe(2);

    expect($decoded['checks']['ledger_mismatches'][0])->toMatchArray([
        'product_id' => $mismatchProduct->id,
        'sku' => 'MIS-001',
        'recorded_quantity' => 25,
        'ledger_balance' => 10,
        'difference' => 15,
    ]);

    expect($decoded['checks']['archived_products_with_stock'][0])->toMatchArray([
        'product_id' => $archivedWithStock->id,
        'sku' => 'ARC-002',
        'quantity' => 8,
    ]);

    $linkReasons = collect($decoded['checks']['invalid_compensating_links'])
        ->pluck('reason', 'transaction_id')
        ->all();

    expect($linkReasons)->toBe([
        $crossProductIn->id => 'self_reference',
        $invalidCrossLink->id => 'product_mismatch',
    ]);

    expect($decoded['checks']['non_positive_transaction_quantities'][0])->toMatchArray([
        'transaction_id' => $zeroTxnId,
        'quantity' => 0,
        'reference_number' => 'ZERO-TXN-01',
    ]);

    expect($decoded['checks']['negative_prices_or_thresholds'][0])->toMatchArray([
        'product_id' => $negativePriceProduct->id,
        'sku' => 'NEG-005',
        'issues' => ['negative_purchase_price', 'negative_selling_price'],
    ]);

    $supplierIssues = collect($decoded['checks']['missing_or_archived_suppliers'])
        ->pluck('issue', 'product_id')
        ->all();

    expect($supplierIssues)->toBe([
        $missingSupplierProduct->id => 'missing_supplier',
        $archivedSupplierProduct->id => 'archived_supplier',
    ]);

    // Verify strictly read-only: no records were mutated or deleted
    expect($mismatchProduct->refresh()->quantity)->toBe(25)
        ->and(Product::withTrashed()->find($archivedWithStock->id)?->quantity)->toBe(8)
        ->and(Product::withTrashed()->find($archivedWithStock->id)?->trashed())->toBeTrue()
        ->and((float) $negativePriceProduct->refresh()->purchase_price)->toBe(-12.50)
        ->and(StockTransaction::query()->whereKey($zeroTxnId)->exists())->toBeTrue();
});

test('check-consistency detects circular compensating transaction chains and products with unbacked opening stock', function () {
    $category = Category::factory()->create();
    $supplier = Supplier::factory()->create();

    // Product with quantity > 0 and no ledger transactions at all
    $unbackedProduct = Product::factory()->create([
        'category_id' => $category->id,
        'supplier_id' => $supplier->id,
        'sku' => 'UNB-100',
        'quantity' => 12,
    ]);

    // Circular compensating chain: txnA -> txnB -> txnA
    $chainProduct = Product::factory()->create([
        'category_id' => $category->id,
        'supplier_id' => $supplier->id,
        'sku' => 'CYC-200',
        'quantity' => 0,
    ]);

    $txnA = StockTransaction::factory()->stockIn()->create([
        'product_id' => $chainProduct->id,
        'supplier_id' => $supplier->id,
        'quantity' => 5,
    ]);

    $txnB = StockTransaction::factory()->stockOut()->create([
        'product_id' => $chainProduct->id,
        'corrected_transaction_id' => $txnA->id,
        'quantity' => 5,
    ]);

    DB::table('stock_transactions')
        ->where('id', $txnA->id)
        ->update(['corrected_transaction_id' => $txnB->id]);

    $exitCode = Artisan::call('stockify:check-consistency', ['--json' => true]);
    $decoded = json_decode(Artisan::output(), true, 512, JSON_THROW_ON_ERROR);

    expect($exitCode)->toBe(Command::FAILURE)
        ->and($decoded['summary']['ledger_mismatches'])->toBe(1)
        ->and($decoded['summary']['invalid_compensating_links'])->toBe(2)
        ->and($decoded['checks']['ledger_mismatches'][0])->toMatchArray([
            'product_id' => $unbackedProduct->id,
            'recorded_quantity' => 12,
            'ledger_balance' => 0,
            'difference' => 12,
        ])
        ->and(collect($decoded['checks']['invalid_compensating_links'])->pluck('reason', 'transaction_id')->all())->toBe([
            $txnA->id => 'circular_reference',
            $txnB->id => 'circular_reference',
        ]);
});
