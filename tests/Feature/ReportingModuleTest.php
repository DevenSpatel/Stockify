<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\StockTransaction;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('unauthenticated and non-admin users cannot access reporting routes', function () {
    $routes = [
        'reports.index',
        'reports.inventory',
        'reports.stock-in',
        'reports.stock-out',
        'reports.stock-movement',
        'reports.low-stock',
        'reports.valuation',
    ];

    foreach ($routes as $routeName) {
        $this->get(route($routeName))->assertRedirect(route('login'));
    }

    $nonAdmin = User::factory()->create(['is_admin' => false]);

    $this->actingAs($nonAdmin)
        ->get(route('reports.inventory'))
        ->assertRedirect(route('login'));
    $this->assertGuest();
});

test('inventory report displays accurate catalog records, valuation, and combined category and supplier filters', function () {
    $admin = User::factory()->admin()->create();
    $hardware = Category::factory()->create(['name' => 'Hardware']);
    $lighting = Category::factory()->create(['name' => 'Lighting']);
    $acme = Supplier::factory()->create(['name' => 'Acme Industrial']);
    $beacon = Supplier::factory()->create(['name' => 'Beacon Goods']);

    $boltProduct = Product::factory()->create([
        'category_id' => $hardware->id,
        'supplier_id' => $acme->id,
        'name' => 'Galvanized Bolt M10',
        'sku' => 'HW-BLT-010',
        'purchase_price' => 4.00,
        'selling_price' => 7.50,
        'quantity' => 25,
    ]);

    $floodlightProduct = Product::factory()->create([
        'category_id' => $lighting->id,
        'supplier_id' => $beacon->id,
        'name' => 'LED Floodlight 50W',
        'sku' => 'LT-FLD-050',
        'purchase_price' => 30.00,
        'selling_price' => 55.00,
        'quantity' => 10,
    ]);

    Model::preventLazyLoading();

    try {
        // Unfiltered
        $this->actingAs($admin)
            ->get(route('reports.inventory'))
            ->assertOk()
            ->assertSee('Galvanized Bolt M10')
            ->assertSee('LED Floodlight 50W')
            ->assertSee('₹100.00')
            ->assertSee('₹300.00')
            ->assertSee('₹400.00');

        // Combined category + supplier filter
        $filteredResponse = $this->actingAs($admin)
            ->get(route('reports.inventory', [
                'category_id' => $hardware->id,
                'supplier_id' => $acme->id,
            ]))
            ->assertOk()
            ->assertSee('Galvanized Bolt M10')
            ->assertViewHas('products', fn ($products): bool => $products->pluck('id')->all() === [$boltProduct->id])
            ->assertViewHas('summary', fn (array $summary): bool => $summary['total_skus'] === 1
                && $summary['total_units'] === 25
                && abs($summary['total_purchase_value'] - 100.00) < 0.001);

        expect($filteredResponse->getContent())
            ->toContain(route('products.show', $boltProduct))
            ->not->toContain(route('products.show', $floodlightProduct));
    } finally {
        Model::preventLazyLoading(false);
    }
});

test('stock in, stock out, and stock movement reports filter accurately by date range, product, category, supplier, and type', function () {
    $admin = User::factory()->admin()->create();
    $hardware = Category::factory()->create(['name' => 'Hardware']);
    $electrical = Category::factory()->create(['name' => 'Electrical']);
    $acme = Supplier::factory()->create(['name' => 'Acme Supply']);
    $volt = Supplier::factory()->create(['name' => 'Volt Supply']);

    $bolt = Product::factory()->create([
        'category_id' => $hardware->id,
        'supplier_id' => $acme->id,
        'name' => 'Hex Bolt M12',
        'sku' => 'HW-M12',
        'quantity' => 60,
    ]);

    $cable = Product::factory()->create([
        'category_id' => $electrical->id,
        'supplier_id' => $volt->id,
        'name' => 'Copper Wire Roll',
        'sku' => 'EL-WR-100',
        'quantity' => 40,
    ]);

    StockTransaction::factory()->stockIn()->create([
        'product_id' => $bolt->id,
        'supplier_id' => $acme->id,
        'quantity' => 80,
        'reference_number' => 'IN-BOLT-DEC01',
        'transaction_date' => '2026-12-01 09:00:00',
    ]);

    StockTransaction::factory()->stockOut()->create([
        'product_id' => $bolt->id,
        'quantity' => 20,
        'reference_number' => 'OUT-BOLT-DEC03',
        'transaction_date' => '2026-12-03 15:00:00',
    ]);

    StockTransaction::factory()->stockIn()->create([
        'product_id' => $cable->id,
        'supplier_id' => $volt->id,
        'quantity' => 50,
        'reference_number' => 'IN-CABLE-DEC05',
        'transaction_date' => '2026-12-05 11:00:00',
    ]);

    StockTransaction::factory()->stockOut()->create([
        'product_id' => $cable->id,
        'quantity' => 10,
        'reference_number' => 'OUT-CABLE-NOV20',
        'transaction_date' => '2026-11-20 14:00:00',
    ]);

    Model::preventLazyLoading();

    try {
        // Stock In report filtered by date range + supplier
        $this->actingAs($admin)
            ->get(route('reports.stock-in', [
                'date_from' => '2026-12-01',
                'date_to' => '2026-12-05',
                'supplier_id' => $acme->id,
            ]))
            ->assertOk()
            ->assertSee('IN-BOLT-DEC01')
            ->assertSee('Acme Supply')
            ->assertDontSee('IN-CABLE-DEC05')
            ->assertDontSee('OUT-BOLT-DEC03')
            ->assertViewHas('summary', fn (array $summary): bool => $summary['total_transactions'] === 1 && $summary['total_quantity'] === 80);

        // Stock Out report filtered by category + date range
        $this->actingAs($admin)
            ->get(route('reports.stock-out', [
                'category_id' => $hardware->id,
                'date_from' => '2026-12-01',
                'date_to' => '2026-12-05',
            ]))
            ->assertOk()
            ->assertSee('OUT-BOLT-DEC03')
            ->assertDontSee('OUT-CABLE-NOV20')
            ->assertDontSee('IN-BOLT-DEC01')
            ->assertViewHas('summary', fn (array $summary): bool => $summary['total_transactions'] === 1 && $summary['total_quantity'] === 20);

        // Combined Stock Movement report with product + date + type
        $this->actingAs($admin)
            ->get(route('reports.stock-movement', [
                'product_id' => $bolt->id,
                'date_from' => '2026-12-01',
                'date_to' => '2026-12-05',
                'type' => 'stock_out',
            ]))
            ->assertOk()
            ->assertSee('OUT-BOLT-DEC03')
            ->assertDontSee('IN-BOLT-DEC01')
            ->assertDontSee('IN-CABLE-DEC05')
            ->assertViewHas('summary', fn (array $summary): bool => $summary['total_transactions'] === 1
                && $summary['total_stock_in'] === 0
                && $summary['total_stock_out'] === 20
                && $summary['net_change'] === -20);
    } finally {
        Model::preventLazyLoading(false);
    }
});

test('low stock report separates low stock from out of stock and supports status filtering', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create();
    $supplier = Supplier::factory()->create();

    $healthy = Product::factory()->create([
        'category_id' => $category->id,
        'supplier_id' => $supplier->id,
        'name' => 'Healthy Item',
        'sku' => 'HLTH-100',
        'quantity' => 15,
        'low_stock_threshold' => 5,
    ]);

    $low = Product::factory()->create([
        'category_id' => $category->id,
        'supplier_id' => $supplier->id,
        'name' => 'Low Stock Item',
        'sku' => 'LOW-003',
        'quantity' => 3,
        'low_stock_threshold' => 5,
    ]);

    $zero = Product::factory()->create([
        'category_id' => $category->id,
        'supplier_id' => $supplier->id,
        'name' => 'Zero Stock Item',
        'sku' => 'ZERO-000',
        'quantity' => 0,
        'low_stock_threshold' => 5,
    ]);

    // Default shows both at or below threshold with clear status labels
    $defaultResponse = $this->actingAs($admin)
        ->get(route('reports.low-stock'))
        ->assertOk()
        ->assertSee('Low Stock Item')
        ->assertSee('Zero Stock Item')
        ->assertViewHas('products', fn ($products): bool => $products->pluck('id')->all() === [$zero->id, $low->id])
        ->assertViewHas('summary', fn (array $summary): bool => $summary['total_alerting'] === 2
            && $summary['low_stock_count'] === 1
            && $summary['out_of_stock_count'] === 1);

    expect($defaultResponse->getContent())->not->toContain(route('products.show', $healthy));

    // Filter to low_stock only
    $lowOnlyResponse = $this->actingAs($admin)
        ->get(route('reports.low-stock', ['stock_status' => 'low_stock']))
        ->assertOk()
        ->assertViewHas('products', fn ($products): bool => $products->pluck('id')->all() === [$low->id]);

    expect($lowOnlyResponse->getContent())
        ->toContain(route('products.show', $low))
        ->not->toContain(route('products.show', $zero));

    // Filter to out_of_stock only
    $zeroOnlyResponse = $this->actingAs($admin)
        ->get(route('reports.low-stock', ['stock_status' => 'out_of_stock']))
        ->assertOk()
        ->assertViewHas('products', fn ($products): bool => $products->pluck('id')->all() === [$zero->id]);

    expect($zeroOnlyResponse->getContent())
        ->toContain(route('products.show', $zero))
        ->not->toContain(route('products.show', $low));
});

test('inventory valuation report calculates purchase and potential selling value accurately including zero quantity items', function () {
    $admin = User::factory()->admin()->create();
    $catA = Category::factory()->create(['name' => 'Tools']);
    $catB = Category::factory()->create(['name' => 'Safety']);

    Product::factory()->create([
        'category_id' => $catA->id,
        'name' => 'Torque Wrench',
        'sku' => 'TL-WRN-01',
        'purchase_price' => 45.50,
        'selling_price' => 80.00,
        'quantity' => 4,
    ]);

    Product::factory()->create([
        'category_id' => $catB->id,
        'name' => 'Safety Goggles',
        'sku' => 'SF-GOG-02',
        'purchase_price' => 12.00,
        'selling_price' => 22.50,
        'quantity' => 10,
    ]);

    Product::factory()->create([
        'category_id' => $catB->id,
        'name' => 'Zero Qty Earplugs',
        'sku' => 'SF-EAR-00',
        'purchase_price' => 99.00,
        'selling_price' => 199.00,
        'quantity' => 0,
    ]);

    // Purchase: (4 * 45.50) + (10 * 12.00) + (0 * 99.00) = 182.00 + 120.00 = 302.00
    // Selling:  (4 * 80.00) + (10 * 22.50) + (0 * 199.00) = 320.00 + 225.00 = 545.00
    $this->actingAs($admin)
        ->get(route('reports.valuation'))
        ->assertOk()
        ->assertSee('₹302.00')
        ->assertSee('₹545.00')
        ->assertSee('Calculation Methodology')
        ->assertSee('not')
        ->assertSee('actual sales revenue or realized profit')
        ->assertViewHas('summary', fn (array $summary): bool => $summary['total_skus'] === 3
            && $summary['in_stock_skus'] === 2
            && $summary['zero_stock_skus'] === 1
            && $summary['total_units'] === 14
            && abs($summary['total_purchase_value'] - 302.00) < 0.001
            && abs($summary['total_selling_value'] - 545.00) < 0.001);
});

test('report pagination preserves active filters and validates invalid filter parameters', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create(['name' => 'Fasteners']);
    $otherCategory = Category::factory()->create(['name' => 'Adhesives']);
    $supplier = Supplier::factory()->create(['name' => 'Northwind']);

    $targetProduct = Product::factory()->create([
        'category_id' => $category->id,
        'supplier_id' => $supplier->id,
        'name' => 'Paginated Hex Nut',
        'sku' => 'PGN-100',
        'quantity' => 200,
    ]);

    $otherProduct = Product::factory()->create([
        'category_id' => $otherCategory->id,
        'supplier_id' => $supplier->id,
        'name' => 'Other Glue',
        'sku' => 'GLU-999',
        'quantity' => 100,
    ]);

    foreach (range(1, 18) as $index) {
        StockTransaction::factory()->stockIn()->create([
            'product_id' => $targetProduct->id,
            'supplier_id' => $supplier->id,
            'quantity' => $index,
            'reference_number' => sprintf('RPT-IN-%02d', $index),
            'transaction_date' => sprintf('2026-12-%02d 10:00:00', min(28, $index)),
        ]);
    }

    StockTransaction::factory()->stockIn()->create([
        'product_id' => $otherProduct->id,
        'supplier_id' => $supplier->id,
        'quantity' => 50,
        'reference_number' => 'RPT-OTHER-99',
        'transaction_date' => '2026-12-10 10:00:00',
    ]);

    $this->actingAs($admin)
        ->get(route('reports.stock-movement', [
            'category_id' => $category->id,
            'type' => 'stock_in',
            'date_from' => '2026-12-01',
            'date_to' => '2026-12-28',
        ]))
        ->assertOk()
        ->assertSee('RPT-IN-18')
        ->assertSee('RPT-IN-04')
        ->assertDontSee('RPT-IN-03')
        ->assertDontSee('RPT-OTHER-99')
        ->assertSee('page=2')
        ->assertSee('category_id='.$category->id)
        ->assertSee('type=stock_in');

    $this->actingAs($admin)
        ->get(route('reports.stock-movement', [
            'category_id' => $category->id,
            'type' => 'stock_in',
            'date_from' => '2026-12-01',
            'date_to' => '2026-12-28',
            'page' => 2,
        ]))
        ->assertOk()
        ->assertSee('RPT-IN-03')
        ->assertSee('RPT-IN-01')
        ->assertDontSee('RPT-IN-18')
        ->assertDontSee('RPT-OTHER-99');

    // Invalid date_to before date_from redirects to clean report URL with error
    $this->actingAs($admin)
        ->get(route('reports.stock-movement', [
            'date_from' => '2026-12-15',
            'date_to' => '2026-12-01',
        ]))
        ->assertRedirect(route('reports.stock-movement'))
        ->assertSessionHasErrors('date_to');

    // Invalid transaction type rejected
    $this->actingAs($admin)
        ->get(route('reports.stock-movement', [
            'type' => 'invalid_type',
        ]))
        ->assertRedirect(route('reports.stock-movement'))
        ->assertSessionHasErrors('type');
});

test('reports render clean empty states when no records exist or filters match nothing', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create();

    $this->actingAs($admin)->get(route('reports.inventory'))->assertOk()->assertSee('No products in catalog');
    $this->actingAs($admin)->get(route('reports.stock-in'))->assertOk()->assertSee('No Stock In transactions recorded');
    $this->actingAs($admin)->get(route('reports.stock-out'))->assertOk()->assertSee('No Stock Out transactions recorded');
    $this->actingAs($admin)->get(route('reports.stock-movement'))->assertOk()->assertSee('No stock movements recorded');
    $this->actingAs($admin)->get(route('reports.low-stock'))->assertOk()->assertSee('No products require replenishment');
    $this->actingAs($admin)->get(route('reports.valuation'))->assertOk()->assertSee('No products available for valuation');

    $this->actingAs($admin)
        ->get(route('reports.inventory', ['category_id' => $category->id]))
        ->assertOk()
        ->assertSee('No matching inventory records')
        ->assertSee('Reset Filters');
});

test('large monetary values use Indian lakh and crore numbering across views and csv export', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create(['name' => 'Heavy Machinery']);
    $supplier = Supplier::factory()->create(['name' => 'Bharat Industrial']);

    $product = Product::factory()->create([
        'category_id' => $category->id,
        'supplier_id' => $supplier->id,
        'name' => 'CNC Lathe',
        'sku' => 'MCH-CNC-01',
        'purchase_price' => 123456.78,
        'selling_price' => 150000.00,
        'quantity' => 10,
    ]);

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('₹12,34,567.80')
        ->assertSee('₹15,00,000.00');

    $this->actingAs($admin)
        ->get(route('products.show', $product))
        ->assertOk()
        ->assertSee('₹1,23,456.78')
        ->assertSee('₹1,50,000.00')
        ->assertSee('₹12,34,567.80');

    $this->actingAs($admin)
        ->get(route('categories.show', $category))
        ->assertOk()
        ->assertSee('₹1,50,000.00');

    $this->actingAs($admin)
        ->get(route('suppliers.show', $supplier))
        ->assertOk()
        ->assertSee('₹1,23,456.78');

    $this->actingAs($admin)
        ->get(route('reports.valuation'))
        ->assertOk()
        ->assertSee('₹12,34,567.80')
        ->assertSee('₹15,00,000.00');

    $csvResponse = $this->actingAs($admin)
        ->get(route('reports.inventory.export', ['format' => 'csv']));

    $csvResponse->assertOk();
    expect($csvResponse->streamedContent())
        ->toContain('"₹1,23,456.78"')
        ->toContain('"₹12,34,567.80"')
        ->toContain('"₹15,00,000.00"');
});
