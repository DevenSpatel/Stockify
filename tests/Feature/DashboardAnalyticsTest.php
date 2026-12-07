<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\StockTransaction;
use App\Models\Supplier;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('dashboard computes accurate catalog, stock, today activity, low-stock, out-of-stock, and valuation metrics without lazy loading', function () {
    $admin = User::factory()->admin()->create();
    $catHardware = Category::factory()->create(['name' => 'Hardware']);
    $catElectrical = Category::factory()->create(['name' => 'Electrical']);
    $supplierA = Supplier::factory()->create(['name' => 'Alpha Supply']);
    $supplierB = Supplier::factory()->create(['name' => 'Beta Supply']);
    Supplier::factory()->create(['name' => 'Gamma Supply']);

    // Healthy stock: 20 * 10.00 = 200.00 cost, 20 * 15.00 = 300.00 selling
    $healthy = Product::factory()->create([
        'category_id' => $catHardware->id,
        'supplier_id' => $supplierA->id,
        'name' => 'Steel Anchor M10',
        'sku' => 'HW-ANC-010',
        'purchase_price' => 10.00,
        'selling_price' => 15.00,
        'quantity' => 20,
        'low_stock_threshold' => 5,
    ]);

    // Low stock (equal to threshold): 4 * 25.00 = 100.00 cost, 4 * 40.00 = 160.00 selling
    $lowEqual = Product::factory()->create([
        'category_id' => $catElectrical->id,
        'supplier_id' => $supplierB->id,
        'name' => 'Circuit Breaker 20A',
        'sku' => 'EL-BRK-020',
        'purchase_price' => 25.00,
        'selling_price' => 40.00,
        'quantity' => 4,
        'low_stock_threshold' => 4,
    ]);

    // Low stock (below threshold): 2 * 50.00 = 100.00 cost, 2 * 75.00 = 150.00 selling
    $lowBelow = Product::factory()->create([
        'category_id' => $catElectrical->id,
        'supplier_id' => $supplierB->id,
        'name' => 'Copper Busbar',
        'sku' => 'EL-BUS-002',
        'purchase_price' => 50.00,
        'selling_price' => 75.00,
        'quantity' => 2,
        'low_stock_threshold' => 6,
    ]);

    // Out of stock (zero quantity): 0 * 100.00 = 0.00 cost, 0 * 150.00 = 0.00 selling
    $outOfStock = Product::factory()->create([
        'category_id' => $catHardware->id,
        'supplier_id' => $supplierA->id,
        'name' => 'Hydraulic Valve',
        'sku' => 'HW-VLV-000',
        'purchase_price' => 100.00,
        'selling_price' => 150.00,
        'quantity' => 0,
        'low_stock_threshold' => 5,
    ]);

    $timezone = (string) config('app.timezone', 'UTC');
    $now = CarbonImmutable::now($timezone);

    // Today's transactions
    StockTransaction::factory()->stockIn()->create([
        'product_id' => $healthy->id,
        'supplier_id' => $supplierA->id,
        'quantity' => 12,
        'reference_number' => 'PO-TODAY-01',
        'transaction_date' => $now->startOfDay()->addHours(2),
    ]);

    StockTransaction::factory()->stockIn()->create([
        'product_id' => $lowEqual->id,
        'supplier_id' => $supplierB->id,
        'quantity' => 8,
        'reference_number' => 'PO-TODAY-02',
        'transaction_date' => $now->startOfDay()->addHours(4),
    ]);

    StockTransaction::factory()->stockOut()->create([
        'product_id' => $healthy->id,
        'quantity' => 5,
        'reference_number' => 'SO-TODAY-01',
        'transaction_date' => $now->startOfDay()->addHours(6),
    ]);

    // Yesterday's transaction (must NOT count toward today's totals)
    StockTransaction::factory()->stockIn()->create([
        'product_id' => $lowBelow->id,
        'supplier_id' => $supplierB->id,
        'quantity' => 99,
        'reference_number' => 'PO-YEST-99',
        'transaction_date' => $now->subDay()->endOfDay(),
    ]);

    Model::preventLazyLoading();

    try {
        $response = $this->actingAs($admin)->get(route('dashboard'));
    } finally {
        Model::preventLazyLoading(false);
    }

    $response->assertOk()
        ->assertViewHas('metrics', function (array $metrics): bool {
            return $metrics['total_products'] === 4
                && $metrics['total_categories'] === 2
                && $metrics['total_suppliers'] === 3
                && $metrics['total_units_in_stock'] === 26
                && $metrics['stock_in_today'] === 20
                && $metrics['stock_out_today'] === 5
                && $metrics['low_stock_products'] === 2
                && $metrics['out_of_stock_products'] === 1
                && abs($metrics['total_purchase_value'] - 400.00) < 0.001
                && abs($metrics['total_selling_value'] - 610.00) < 0.001;
        })
        ->assertSee('₹400.00')
        ->assertSee('₹610.00')
        ->assertSee('not actual sales revenue or realized profit')
        ->assertSee('Circuit Breaker 20A')
        ->assertSee('Copper Busbar')
        ->assertSee('Hydraulic Valve')
        ->assertSee(route('products.show', $lowEqual), false)
        ->assertSee(route('products.show', $outOfStock), false)
        ->assertSee('PO-TODAY-01')
        ->assertSee('SO-TODAY-01')
        ->assertSee(route('stock-transactions.index'), false);
});

test('today stock in and stock out metrics respect configured application timezone', function () {
    $admin = User::factory()->admin()->create();
    $product = Product::factory()->create(['quantity' => 50]);

    config()->set('app.timezone', 'Asia/Tokyo');
    $tokyoNow = CarbonImmutable::now('Asia/Tokyo');
    $tokyoStart = $tokyoNow->startOfDay();

    StockTransaction::factory()->stockIn()->create([
        'product_id' => $product->id,
        'quantity' => 14,
        'transaction_date' => $tokyoStart->addMinutes(15),
    ]);

    StockTransaction::factory()->stockOut()->create([
        'product_id' => $product->id,
        'quantity' => 3,
        'transaction_date' => $tokyoStart->addMinutes(30),
    ]);

    // Just before Tokyo midnight (yesterday in Tokyo)
    StockTransaction::factory()->stockIn()->create([
        'product_id' => $product->id,
        'quantity' => 100,
        'transaction_date' => $tokyoStart->subMinute(),
    ]);

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertViewHas('metrics', fn (array $metrics): bool => $metrics['stock_in_today'] === 14 && $metrics['stock_out_today'] === 3);
});

test('reorder threshold defaults to 5 on product creation and can be configured and updated', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create();
    $supplier = Supplier::factory()->create();

    // Default threshold when omitted
    $this->actingAs($admin)->post(route('products.store'), [
        'name' => 'Default Threshold Bolt',
        'sku' => 'DEF-THR-01',
        'category_id' => $category->id,
        'supplier_id' => $supplier->id,
        'purchase_price' => '1.00',
        'selling_price' => '2.00',
    ])->assertRedirect(route('products.index'));

    $defaultProduct = Product::query()->where('sku', 'DEF-THR-01')->firstOrFail();
    expect($defaultProduct->low_stock_threshold)->toBe(5);

    // Explicit custom threshold on creation
    $this->actingAs($admin)->post(route('products.store'), [
        'name' => 'Custom Threshold Cable',
        'sku' => 'CST-THR-02',
        'category_id' => $category->id,
        'supplier_id' => $supplier->id,
        'purchase_price' => '5.00',
        'selling_price' => '9.00',
        'low_stock_threshold' => 12,
    ])->assertRedirect(route('products.index'));

    $customProduct = Product::query()->where('sku', 'CST-THR-02')->firstOrFail();
    expect($customProduct->low_stock_threshold)->toBe(12);

    // Update threshold via product edit endpoint
    $this->actingAs($admin)->put(route('products.update', $customProduct), [
        'name' => 'Custom Threshold Cable',
        'sku' => 'CST-THR-02',
        'category_id' => $category->id,
        'supplier_id' => $supplier->id,
        'purchase_price' => '5.00',
        'selling_price' => '9.00',
        'low_stock_threshold' => 20,
    ])->assertRedirect(route('products.index'));

    expect($customProduct->refresh()->low_stock_threshold)->toBe(20);

    // Update threshold directly from product detail page
    $this->actingAs($admin)->patch(route('products.threshold.update', $customProduct), [
        'low_stock_threshold' => 8,
    ])->assertRedirect(route('products.show', $customProduct))
        ->assertSessionHas('status');

    expect($customProduct->refresh()->low_stock_threshold)->toBe(8);

    // Reject negative threshold
    $this->actingAs($admin)
        ->from(route('products.show', $customProduct))
        ->patch(route('products.threshold.update', $customProduct), [
            'low_stock_threshold' => -2,
        ])
        ->assertRedirect(route('products.show', $customProduct))
        ->assertSessionHasErrors('low_stock_threshold');

    expect($customProduct->refresh()->low_stock_threshold)->toBe(8);
});

test('stock movement analytics charts use actual database records and respect date range filters', function () {
    $admin = User::factory()->admin()->create();
    $bolt = Product::factory()->create(['name' => 'Anchor Bolt', 'sku' => 'ANC-100', 'quantity' => 100]);
    $cable = Product::factory()->create(['name' => 'Power Cable', 'sku' => 'PWR-200', 'quantity' => 50]);

    StockTransaction::factory()->stockIn()->create([
        'product_id' => $bolt->id,
        'quantity' => 40,
        'transaction_date' => '2026-11-15 10:00:00',
    ]);

    StockTransaction::factory()->stockOut()->create([
        'product_id' => $bolt->id,
        'quantity' => 15,
        'transaction_date' => '2026-12-01 11:00:00',
    ]);

    StockTransaction::factory()->stockIn()->create([
        'product_id' => $cable->id,
        'quantity' => 25,
        'transaction_date' => '2026-12-03 14:00:00',
    ]);

    // Range covering Nov 15 and Dec 1-3
    $this->actingAs($admin)
        ->get(route('dashboard', ['date_from' => '2026-11-01', 'date_to' => '2026-12-05']))
        ->assertOk()
        ->assertViewHas('movementAnalytics', function (array $analytics): bool {
            $comparison = $analytics['comparison'];
            $months = collect($analytics['monthly_series'])->keyBy('month');
            $products = $analytics['product_summaries']->keyBy('sku');

            return $analytics['has_transactions'] === true
                && $comparison['total_in'] === 65
                && $comparison['total_out'] === 15
                && $comparison['net_change'] === 50
                && $months->get('2026-11')['stock_in'] === 40
                && $months->get('2026-12')['stock_in'] === 25
                && $months->get('2026-12')['stock_out'] === 15
                && $products->get('ANC-100')->stock_in_total === 40
                && $products->get('ANC-100')->stock_out_total === 15
                && $products->get('PWR-200')->stock_in_total === 25;
        })
        ->assertSee('Anchor Bolt')
        ->assertSee('Power Cable')
        ->assertSee('Nov 2026')
        ->assertSee('Dec 2026');

    // Empty period with no transactions shows explicit empty state without fabricating data
    $this->actingAs($admin)
        ->get(route('dashboard', ['date_from' => '2026-01-01', 'date_to' => '2026-01-10']))
        ->assertOk()
        ->assertViewHas('movementAnalytics', fn (array $analytics): bool => $analytics['has_transactions'] === false)
        ->assertSee('No stock movements in this date range')
        ->assertSee('No monthly data');

    // Invalid date range rejected cleanly
    $this->actingAs($admin)
        ->get(route('dashboard', ['date_from' => '2026-12-10', 'date_to' => '2026-12-01']))
        ->assertRedirect(route('dashboard'))
        ->assertSessionHasErrors('date_to');
});
