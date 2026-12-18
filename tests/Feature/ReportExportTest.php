<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\StockTransaction;
use App\Models\Supplier;
use App\Models\User;
use App\Models\ValuationExport;
use App\ValuationExportStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

uses(RefreshDatabase::class);

function readXlsxXmlContents(string $path): string
{
    $zip = new ZipArchive;
    expect($zip->open($path))->toBeTrue();

    $combined = '';
    for ($index = 0; $index < $zip->numFiles; $index++) {
        $name = $zip->getNameIndex($index);
        if (is_string($name) && str_ends_with($name, '.xml')) {
            $combined .= (string) $zip->getFromIndex($index);
        }
    }

    $zip->close();

    return $combined;
}

test('unauthenticated and non-admin users cannot access report or transaction export endpoints', function () {
    $routes = [
        fn (): string => route('reports.inventory.export', ['format' => 'csv']),
        fn (): string => route('reports.stock-in.export', ['format' => 'csv']),
        fn (): string => route('reports.stock-out.export', ['format' => 'csv']),
        fn (): string => route('stock-transactions.export', ['format' => 'csv']),
    ];

    foreach ($routes as $urlBuilder) {
        $this->get($urlBuilder())->assertRedirect(route('login'));
    }

    $this->post(route('reports.valuation.export'))->assertRedirect(route('login'));

    $nonAdmin = User::factory()->create(['is_admin' => false]);

    $this->actingAs($nonAdmin)
        ->get(route('reports.inventory.export', ['format' => 'csv']))
        ->assertRedirect(route('login'));
    $this->assertGuest();

    $this->actingAs($nonAdmin)
        ->post(route('reports.valuation.export'))
        ->assertRedirect(route('login'));
    $this->assertGuest();
});

test('inventory report exports csv and excel respecting active filters and neutralizing formula injection', function () {
    $admin = User::factory()->admin()->create();
    $hardware = Category::factory()->create(['name' => 'Hardware']);
    $lighting = Category::factory()->create(['name' => 'Lighting']);
    $acme = Supplier::factory()->create(['name' => 'Acme Supply']);
    $beacon = Supplier::factory()->create(['name' => 'Beacon Corp']);

    Product::factory()->create([
        'category_id' => $hardware->id,
        'supplier_id' => $acme->id,
        'name' => '=CMD|calc',
        'sku' => 'HW-BOLT-01',
        'purchase_price' => 12.50,
        'selling_price' => 20.00,
        'quantity' => 10,
        'low_stock_threshold' => 5,
    ]);

    Product::factory()->create([
        'category_id' => $lighting->id,
        'supplier_id' => $beacon->id,
        'name' => 'LED Panel 40W',
        'sku' => 'LT-LED-99',
        'purchase_price' => 50.00,
        'selling_price' => 90.00,
        'quantity' => 5,
        'low_stock_threshold' => 5,
    ]);

    Model::preventLazyLoading();

    try {
        // CSV export filtered to Hardware category
        $csvResponse = $this->actingAs($admin)->get(route('reports.inventory.export', [
            'format' => 'csv',
            'category_id' => $hardware->id,
        ]));

        $csvResponse->assertOk();
        expect($csvResponse->headers->get('content-type'))->toContain('text/csv')
            ->and($csvResponse->headers->get('content-disposition'))->toContain('.csv');

        $csvContent = $csvResponse->streamedContent();

        expect($csvContent)
            ->toContain('SKU,"Product Name",Category,Supplier,Quantity')
            ->toContain('Purchase Price (INR)')
            ->toContain('HW-BOLT-01')
            ->toContain("'=CMD|calc")
            ->toContain('₹12.50')
            ->toContain('₹125.00')
            ->not->toContain('LT-LED-99')
            ->not->toContain('LED Panel 40W')
            ->not->toContain($admin->password);

        // Excel (.xlsx) export filtered to Hardware category
        $xlsxResponse = $this->actingAs($admin)->get(route('reports.inventory.export', [
            'format' => 'xlsx',
            'category_id' => $hardware->id,
        ]));

        $xlsxResponse->assertOk();
        expect($xlsxResponse->headers->get('content-type'))->toContain('spreadsheetml.sheet')
            ->and($xlsxResponse->headers->get('content-disposition'))->toContain('.xlsx');

        $baseResponse = $xlsxResponse->baseResponse;
        expect($baseResponse)->toBeInstanceOf(BinaryFileResponse::class);
        $filePath = $baseResponse->getFile()->getPathname();

        $xml = readXlsxXmlContents($filePath);
        @unlink($filePath);

        expect($xml)
            ->toContain('HW-BOLT-01')
            ->toContain("'=CMD|calc")
            ->toContain('Hardware')
            ->toContain('Acme Supply')
            ->toContain('₹-4009')
            ->not->toContain('LT-LED-99');
    } finally {
        Model::preventLazyLoading(false);
    }
});

test('stock in and stock out reports export csv and excel respecting date and supplier filters', function () {
    $admin = User::factory()->admin()->create();
    $acme = Supplier::factory()->create(['name' => 'Acme Supply']);
    $volt = Supplier::factory()->create(['name' => 'Volt Distribution']);

    $bolt = Product::factory()->create(['supplier_id' => $acme->id, 'name' => 'Anchor Bolt', 'sku' => 'ANC-01']);
    $wire = Product::factory()->create(['supplier_id' => $volt->id, 'name' => 'Copper Wire', 'sku' => 'WIR-02']);

    StockTransaction::factory()->stockIn()->create([
        'product_id' => $bolt->id,
        'supplier_id' => $acme->id,
        'quantity' => 30,
        'reference_number' => 'PO-ACME-1201',
        'transaction_date' => '2026-12-01 09:00:00',
    ]);

    StockTransaction::factory()->stockIn()->create([
        'product_id' => $wire->id,
        'supplier_id' => $volt->id,
        'quantity' => 50,
        'reference_number' => 'PO-VOLT-1205',
        'transaction_date' => '2026-12-05 11:00:00',
    ]);

    StockTransaction::factory()->stockOut()->create([
        'product_id' => $bolt->id,
        'quantity' => 12,
        'reference_number' => 'SO-BOLT-1203',
        'transaction_date' => '2026-12-03 15:00:00',
    ]);

    // Stock In CSV with supplier filter
    $inCsv = $this->actingAs($admin)->get(route('reports.stock-in.export', [
        'format' => 'csv',
        'supplier_id' => $acme->id,
        'date_from' => '2026-12-01',
        'date_to' => '2026-12-05',
    ]));

    $inCsv->assertOk();
    expect($inCsv->streamedContent())
        ->toContain('PO-ACME-1201')
        ->toContain('Quantity Received')
        ->not->toContain('PO-VOLT-1205')
        ->not->toContain('SO-BOLT-1203');

    // Stock In XLSX
    $inXlsx = $this->actingAs($admin)->get(route('reports.stock-in.export', [
        'format' => 'xlsx',
        'supplier_id' => $acme->id,
    ]));
    $inXlsx->assertOk();
    $inFile = $inXlsx->baseResponse->getFile()->getPathname();
    $inXml = readXlsxXmlContents($inFile);
    @unlink($inFile);
    expect($inXml)->toContain('PO-ACME-1201')->not->toContain('PO-VOLT-1205');

    // Stock Out CSV
    $outCsv = $this->actingAs($admin)->get(route('reports.stock-out.export', [
        'format' => 'csv',
        'date_from' => '2026-12-01',
        'date_to' => '2026-12-05',
    ]));

    $outCsv->assertOk();
    expect($outCsv->streamedContent())
        ->toContain('SO-BOLT-1203')
        ->toContain('Quantity Dispatched')
        ->not->toContain('PO-ACME-1201');

    // Stock Out XLSX
    $outXlsx = $this->actingAs($admin)->get(route('reports.stock-out.export', ['format' => 'xlsx']));
    $outXlsx->assertOk();
    $outFile = $outXlsx->baseResponse->getFile()->getPathname();
    $outXml = readXlsxXmlContents($outFile);
    @unlink($outFile);
    expect($outXml)->toContain('SO-BOLT-1203')->not->toContain('PO-ACME-1201');
});

test('transaction history exports csv and excel respecting search, type, and date filters', function () {
    $admin = User::factory()->admin()->create();
    $product = Product::factory()->create(['name' => 'Torque Wrench', 'sku' => 'TRQ-500']);

    StockTransaction::factory()->stockIn()->create([
        'product_id' => $product->id,
        'quantity' => 25,
        'reference_number' => 'TXN-IN-01',
        'transaction_date' => '2026-12-02 10:00:00',
    ]);

    StockTransaction::factory()->stockOut()->create([
        'product_id' => $product->id,
        'quantity' => 7,
        'reference_number' => 'TXN-OUT-02',
        'transaction_date' => '2026-12-04 14:00:00',
    ]);

    $csvResponse = $this->actingAs($admin)->get(route('stock-transactions.export', [
        'format' => 'csv',
        'search' => 'TRQ-500',
        'type' => 'stock_out',
        'date_from' => '2026-12-03',
        'date_to' => '2026-12-05',
    ]));

    $csvResponse->assertOk();
    expect($csvResponse->streamedContent())
        ->toContain('TXN-OUT-02')
        ->toContain('Stock Out')
        ->not->toContain('TXN-IN-01');

    $xlsxResponse = $this->actingAs($admin)->get(route('stock-transactions.export', [
        'format' => 'xlsx',
        'search' => 'TRQ-500',
        'type' => 'stock_in',
    ]));

    $xlsxResponse->assertOk();
    $file = $xlsxResponse->baseResponse->getFile()->getPathname();
    $xml = readXlsxXmlContents($file);
    @unlink($file);

    expect($xml)
        ->toContain('TXN-IN-01')
        ->toContain('Stock In')
        ->not->toContain('TXN-OUT-02');
});

test('inventory valuation report queues and exports valid pdf reflecting active filters', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create(['name' => 'Tools']);
    $otherCategory = Category::factory()->create(['name' => 'Packaging']);

    Product::factory()->create([
        'category_id' => $category->id,
        'name' => 'Precision Caliper',
        'sku' => 'TL-CAL-01',
        'purchase_price' => 40.00,
        'selling_price' => 75.00,
        'quantity' => 5,
    ]);

    Product::factory()->create([
        'category_id' => $otherCategory->id,
        'name' => 'Shipping Box',
        'sku' => 'PKG-BOX-01',
        'purchase_price' => 2.00,
        'selling_price' => 4.00,
        'quantity' => 10,
    ]);

    $response = $this->actingAs($admin)->post(route('reports.valuation.export', [
        'category_id' => $category->id,
    ]));

    $response->assertRedirect(route('reports.valuation', ['category_id' => $category->id]));

    $export = ValuationExport::query()->latest('id')->firstOrFail();

    expect($export->status)->toBe(ValuationExportStatus::Completed)
        ->and($export->disk)->toBe('local')
        ->and($export->file_path)->not->toBeNull();

    $downloadResponse = $this->actingAs($admin)->get(route('reports.valuation.exports.download', $export));

    $downloadResponse->assertOk();
    expect($downloadResponse->headers->get('content-type'))->toContain('application/pdf')
        ->and($downloadResponse->headers->get('content-disposition'))->toContain('.pdf');

    $pdfContent = $downloadResponse->streamedContent();
    expect(substr($pdfContent, 0, 5))->toBe('%PDF-')
        ->and(strlen($pdfContent))->toBeGreaterThan(1000);

    Storage::disk('local')->delete($export->file_path);
});

test('export handles larger datasets cleanly via streaming cursor', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create();
    $supplier = Supplier::factory()->create();

    Product::factory()->count(120)->create([
        'category_id' => $category->id,
        'supplier_id' => $supplier->id,
    ]);

    $csvResponse = $this->actingAs($admin)->get(route('reports.inventory.export', ['format' => 'csv']));
    $csvResponse->assertOk();

    $lines = array_filter(explode("\n", trim($csvResponse->streamedContent())));
    expect(count($lines))->toBe(121);
});

test('tabular export endpoints return 404 for unsupported formats', function () {
    $admin = User::factory()->admin()->create();

    $routes = [
        route('reports.inventory.export', ['format' => 'pdf']),
        route('reports.stock-in.export', ['format' => 'json']),
        route('reports.stock-out.export', ['format' => 'xml']),
        route('stock-transactions.export', ['format' => 'invalid']),
    ];

    foreach ($routes as $url) {
        $this->actingAs($admin)->get($url)->assertNotFound();
    }
});
