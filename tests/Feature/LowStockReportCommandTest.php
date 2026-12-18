<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;

uses(RefreshDatabase::class);

test('low-stock-report displays alerting products with sku, name, supplier, category, stock, threshold, and reorder deficit', function () {
    $hardware = Category::factory()->create(['name' => 'Hardware', 'slug' => 'hardware']);
    $safety = Category::factory()->create(['name' => 'Safety', 'slug' => 'safety']);
    $acme = Supplier::factory()->create(['name' => 'Acme Supply']);
    $beacon = Supplier::factory()->create(['name' => 'Beacon Goods']);

    // Healthy product (above threshold) - excluded
    Product::factory()->create([
        'category_id' => $hardware->id,
        'supplier_id' => $acme->id,
        'name' => 'Healthy Bolt',
        'sku' => 'HLTH-100',
        'quantity' => 20,
        'low_stock_threshold' => 5,
    ]);

    // Low-stock product (quantity 3, threshold 8 -> deficit 5)
    Product::factory()->create([
        'category_id' => $hardware->id,
        'supplier_id' => $acme->id,
        'name' => 'Low Stock Nut',
        'sku' => 'LOW-003',
        'quantity' => 3,
        'low_stock_threshold' => 8,
    ]);

    // Out-of-stock product (quantity 0, threshold 6 -> deficit 6)
    Product::factory()->create([
        'category_id' => $safety->id,
        'supplier_id' => $beacon->id,
        'name' => 'Out Helmet',
        'sku' => 'OUT-000',
        'quantity' => 0,
        'low_stock_threshold' => 6,
    ]);

    // Archived zero-stock product - excluded
    $archived = Product::factory()->create([
        'category_id' => $hardware->id,
        'supplier_id' => $acme->id,
        'name' => 'Archived Screw',
        'sku' => 'ARC-000',
        'quantity' => 0,
        'low_stock_threshold' => 5,
    ]);
    $archived->delete();

    Model::preventLazyLoading();

    try {
        $this->artisan('stockify:low-stock-report')
            ->expectsOutputToContain('Stockify Low Stock Report')
            ->expectsOutputToContain('OUT-000')
            ->expectsOutputToContain('Out Helmet')
            ->expectsOutputToContain('Beacon Goods')
            ->expectsOutputToContain('Safety')
            ->expectsOutputToContain('LOW-003')
            ->expectsOutputToContain('Low Stock Nut')
            ->expectsOutputToContain('Acme Supply')
            ->expectsOutputToContain('Hardware')
            ->doesntExpectOutputToContain('HLTH-100')
            ->doesntExpectOutputToContain('ARC-000')
            ->assertExitCode(Command::SUCCESS);

        $exitCode = Artisan::call('stockify:low-stock-report', ['--json' => true]);
        $decoded = json_decode(Artisan::output(), true, 512, JSON_THROW_ON_ERROR);
    } finally {
        Model::preventLazyLoading(false);
    }

    expect($exitCode)->toBe(Command::SUCCESS)
        ->and($decoded['summary'])->toBe([
            'total_alerting' => 2,
            'low_stock_count' => 1,
            'out_of_stock_count' => 1,
            'total_reorder_deficit' => 11,
        ])
        ->and($decoded['products'])->toHaveCount(2);

    expect($decoded['products'][0])->toMatchArray([
        'sku' => 'OUT-000',
        'name' => 'Out Helmet',
        'supplier' => 'Beacon Goods',
        'category' => 'Safety',
        'current_stock' => 0,
        'threshold' => 6,
        'reorder_deficit' => 6,
        'stock_status' => 'out_of_stock',
    ]);

    expect($decoded['products'][1])->toMatchArray([
        'sku' => 'LOW-003',
        'name' => 'Low Stock Nut',
        'supplier' => 'Acme Supply',
        'category' => 'Hardware',
        'current_stock' => 3,
        'threshold' => 8,
        'reorder_deficit' => 5,
        'stock_status' => 'low_stock',
    ]);
});

test('low-stock-report supports status, category, and supplier filters', function () {
    $hardware = Category::factory()->create(['name' => 'Hardware', 'slug' => 'hardware']);
    $lighting = Category::factory()->create(['name' => 'Lighting', 'slug' => 'lighting']);
    $acme = Supplier::factory()->create(['name' => 'Acme Supply']);
    $volt = Supplier::factory()->create(['name' => 'Volt Supply']);

    Product::factory()->create([
        'category_id' => $hardware->id,
        'supplier_id' => $acme->id,
        'name' => 'Hardware Low',
        'sku' => 'HW-LOW-1',
        'quantity' => 2,
        'low_stock_threshold' => 5,
    ]);

    Product::factory()->create([
        'category_id' => $hardware->id,
        'supplier_id' => $volt->id,
        'name' => 'Hardware Out',
        'sku' => 'HW-OUT-2',
        'quantity' => 0,
        'low_stock_threshold' => 4,
    ]);

    Product::factory()->create([
        'category_id' => $lighting->id,
        'supplier_id' => $acme->id,
        'name' => 'Lighting Out',
        'sku' => 'LT-OUT-3',
        'quantity' => 0,
        'low_stock_threshold' => 7,
    ]);

    // Filter by --status=low_stock
    Artisan::call('stockify:low-stock-report', [
        '--status' => 'low_stock',
        '--json' => true,
    ]);
    $lowOnly = json_decode(Artisan::output(), true, 512, JSON_THROW_ON_ERROR);
    expect(collect($lowOnly['products'])->pluck('sku')->all())->toBe(['HW-LOW-1'])
        ->and($lowOnly['summary']['total_alerting'])->toBe(1)
        ->and($lowOnly['summary']['total_reorder_deficit'])->toBe(3);

    // Filter by --status=out_of_stock
    Artisan::call('stockify:low-stock-report', [
        '--status' => 'out_of_stock',
        '--json' => true,
    ]);
    $outOnly = json_decode(Artisan::output(), true, 512, JSON_THROW_ON_ERROR);
    expect(collect($outOnly['products'])->pluck('sku')->all())->toBe(['HW-OUT-2', 'LT-OUT-3']);

    // Filter by category ID and supplier name
    Artisan::call('stockify:low-stock-report', [
        '--category' => (string) $hardware->id,
        '--supplier' => 'Volt Supply',
        '--json' => true,
    ]);
    $byCatIdAndSupName = json_decode(Artisan::output(), true, 512, JSON_THROW_ON_ERROR);
    expect(collect($byCatIdAndSupName['products'])->pluck('sku')->all())->toBe(['HW-OUT-2']);

    // Filter by category slug and supplier ID
    Artisan::call('stockify:low-stock-report', [
        '--category' => 'lighting',
        '--supplier' => (string) $acme->id,
        '--json' => true,
    ]);
    $byCatSlugAndSupId = json_decode(Artisan::output(), true, 512, JSON_THROW_ON_ERROR);
    expect(collect($byCatSlugAndSupId['products'])->pluck('sku')->all())->toBe(['LT-OUT-3']);

    // Unknown category yields 0 results cleanly
    Artisan::call('stockify:low-stock-report', [
        '--category' => 'non-existent-category',
        '--json' => true,
    ]);
    $unknownCategory = json_decode(Artisan::output(), true, 512, JSON_THROW_ON_ERROR);
    expect($unknownCategory['products'])->toBeEmpty()
        ->and($unknownCategory['summary']['total_alerting'])->toBe(0);
});

test('low-stock-report handles fail-on-alerts and invalid status values', function () {
    $category = Category::factory()->create(['name' => 'Tools']);
    $supplier = Supplier::factory()->create(['name' => 'Toolmaker']);

    Product::factory()->create([
        'category_id' => $category->id,
        'supplier_id' => $supplier->id,
        'name' => 'Healthy Wrench',
        'sku' => 'WRN-OK',
        'quantity' => 25,
        'low_stock_threshold' => 5,
    ]);

    // No alerting products: --fail-on-alerts exits 0
    $this->artisan('stockify:low-stock-report', ['--fail-on-alerts' => true])
        ->expectsOutputToContain('No alerting products found matching the selected criteria.')
        ->assertExitCode(Command::SUCCESS);

    // Add a low-stock product: --fail-on-alerts exits 1 in both console and json mode
    Product::factory()->create([
        'category_id' => $category->id,
        'supplier_id' => $supplier->id,
        'name' => 'Low Pliers',
        'sku' => 'PLR-LOW',
        'quantity' => 2,
        'low_stock_threshold' => 5,
    ]);

    $this->artisan('stockify:low-stock-report', ['--fail-on-alerts' => true])
        ->expectsOutputToContain('PLR-LOW')
        ->expectsOutputToContain('Alerting inventory found')
        ->assertExitCode(Command::FAILURE);

    $jsonFailExitCode = Artisan::call('stockify:low-stock-report', [
        '--fail-on-alerts' => true,
        '--json' => true,
    ]);
    $decoded = json_decode(Artisan::output(), true, 512, JSON_THROW_ON_ERROR);

    expect($jsonFailExitCode)->toBe(Command::FAILURE)
        ->and($decoded['summary']['total_alerting'])->toBe(1);

    // Filtering out the alert via --status=out_of_stock with --fail-on-alerts exits 0
    $this->artisan('stockify:low-stock-report', [
        '--status' => 'out_of_stock',
        '--fail-on-alerts' => true,
    ])->assertExitCode(Command::SUCCESS);

    // Invalid status returns Command::INVALID
    $this->artisan('stockify:low-stock-report', ['--status' => 'bogus'])
        ->expectsOutputToContain('Invalid --status value "bogus"')
        ->assertExitCode(Command::INVALID);
});
