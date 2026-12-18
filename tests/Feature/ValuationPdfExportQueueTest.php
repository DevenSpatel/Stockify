<?php

use App\Jobs\GenerateValuationPdfExportJob;
use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Models\ValuationExport;
use App\Services\ReportExportService;
use App\ValuationExportStatus;
use Illuminate\Contracts\Queue\Job;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('requesting a valuation pdf export creates a pending record and dispatches the queued job with normalized filters', function () {
    Queue::fake();

    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create(['name' => 'Electronics']);
    $supplier = Supplier::factory()->create(['name' => 'Apex Supply']);
    $product = Product::factory()->create([
        'category_id' => $category->id,
        'supplier_id' => $supplier->id,
        'name' => 'Digital Multimeter',
        'sku' => 'EL-DMM-01',
    ]);

    $response = $this->actingAs($admin)->post(route('reports.valuation.export'), [
        'search' => '  Multimeter  ',
        'product_id' => (string) $product->id,
        'category_id' => (string) $category->id,
        'supplier_id' => (string) $supplier->id,
        'stock_status' => 'in_stock',
    ]);

    $response->assertRedirect(route('reports.valuation', [
        'search' => 'Multimeter',
        'product_id' => $product->id,
        'category_id' => $category->id,
        'supplier_id' => $supplier->id,
        'stock_status' => 'in_stock',
    ]))->assertSessionHas('status');

    $export = ValuationExport::query()->firstOrFail();

    expect($export->user_id)->toBe($admin->id)
        ->and($export->status)->toBe(ValuationExportStatus::Pending)
        ->and($export->filters)->toBe([
            'search' => 'Multimeter',
            'product_id' => $product->id,
            'category_id' => $category->id,
            'supplier_id' => $supplier->id,
            'stock_status' => 'in_stock',
        ])
        ->and($export->file_path)->toBeNull();

    Queue::assertPushed(GenerateValuationPdfExportJob::class, function (GenerateValuationPdfExportJob $job) use ($export): bool {
        return $job->valuationExportId === $export->id
            && $job->afterCommit === true;
    });
});

test('queued valuation pdf job transitions status, preserves filters and valuation calculations, and stores pdf privately', function () {
    Storage::fake('local');

    $admin = User::factory()->admin()->create();
    $tools = Category::factory()->create(['name' => 'Tools']);
    $packaging = Category::factory()->create(['name' => 'Packaging']);
    $supplier = Supplier::factory()->create(['name' => 'Prime Hardware']);

    Product::factory()->create([
        'category_id' => $tools->id,
        'supplier_id' => $supplier->id,
        'name' => 'Torque Wrench',
        'sku' => 'TL-TRQ-10',
        'purchase_price' => 150.00,
        'selling_price' => 240.00,
        'quantity' => 4,
    ]);

    Product::factory()->create([
        'category_id' => $packaging->id,
        'supplier_id' => $supplier->id,
        'name' => 'Carton Tape',
        'sku' => 'PK-TAP-02',
        'purchase_price' => 25.00,
        'selling_price' => 45.00,
        'quantity' => 10,
    ]);

    $export = ValuationExport::factory()->create([
        'user_id' => $admin->id,
        'status' => ValuationExportStatus::Pending,
        'filters' => [
            'search' => null,
            'product_id' => null,
            'category_id' => $tools->id,
            'supplier_id' => null,
            'stock_status' => 'in_stock',
        ],
    ]);

    $job = new GenerateValuationPdfExportJob($export->id);
    $job->handle(app(ReportExportService::class));

    $export->refresh();

    expect($export->status)->toBe(ValuationExportStatus::Completed)
        ->and($export->attempts)->toBe(1)
        ->and($export->disk)->toBe('local')
        ->and($export->file_path)->toBe('exports/valuation/'.$export->uuid.'.pdf')
        ->and($export->file_name)->toStartWith('stockify-inventory-valuation-')
        ->and($export->file_name)->toEndWith('.pdf')
        ->and($export->file_size)->toBeGreaterThan(1000)
        ->and($export->started_at)->not->toBeNull()
        ->and($export->completed_at)->not->toBeNull()
        ->and($export->failed_at)->toBeNull()
        ->and($export->error_message)->toBeNull();

    Storage::disk('local')->assertExists($export->file_path);

    $pdfContents = Storage::disk('local')->get($export->file_path);
    expect(substr((string) $pdfContents, 0, 5))->toBe('%PDF-');

    $statusResponse = $this->actingAs($admin)->getJson(route('reports.valuation.exports.show', $export));
    $statusResponse->assertOk()
        ->assertJson([
            'uuid' => $export->uuid,
            'status' => 'completed',
            'status_label' => 'Completed',
            'file_name' => $export->file_name,
            'download_url' => route('reports.valuation.exports.download', $export),
        ]);

    $downloadResponse = $this->actingAs($admin)->get(route('reports.valuation.exports.download', $export));
    $downloadResponse->assertOk();
    expect($downloadResponse->headers->get('content-type'))->toContain('application/pdf')
        ->and($downloadResponse->headers->get('content-disposition'))->toContain($export->file_name)
        ->and(substr($downloadResponse->streamedContent(), 0, 5))->toBe('%PDF-');
});

test('generated pdf files on private local storage cannot be accessed directly via public urls', function () {
    Storage::fake('local');

    $admin = User::factory()->admin()->create();
    $export = ValuationExport::factory()->completed()->create([
        'user_id' => $admin->id,
    ]);

    Storage::disk('local')->put($export->file_path, '%PDF-1.4 test payload');

    $directResponse = $this->actingAs($admin)->get('/storage/'.$export->file_path);
    expect($directResponse->getStatusCode())->toBeIn([401, 403, 404]);

    $guestDirectResponse = $this->get('/storage/'.$export->file_path);
    expect($guestDirectResponse->getStatusCode())->toBeIn([401, 403, 404]);
});

test('users can only view status and download their own valuation exports', function () {
    Storage::fake('local');

    $ownerAdmin = User::factory()->admin()->create();
    $otherAdmin = User::factory()->admin()->create();
    $nonAdmin = User::factory()->create(['is_admin' => false]);

    $ownerExport = ValuationExport::factory()->completed()->create([
        'user_id' => $ownerAdmin->id,
    ]);

    Storage::disk('local')->put($ownerExport->file_path, '%PDF-1.4 private');

    // Unauthenticated access is redirected to login
    $this->get(route('reports.valuation.exports.show', $ownerExport))->assertRedirect(route('login'));
    $this->get(route('reports.valuation.exports.download', $ownerExport))->assertRedirect(route('login'));

    // Non-admin user is rejected by admin middleware
    $this->actingAs($nonAdmin)
        ->get(route('reports.valuation.exports.download', $ownerExport))
        ->assertRedirect(route('login'));
    $this->assertGuest();

    // Another admin cannot view status or download another user's export
    $this->actingAs($otherAdmin)
        ->getJson(route('reports.valuation.exports.show', $ownerExport))
        ->assertForbidden();

    $this->actingAs($otherAdmin)
        ->get(route('reports.valuation.exports.download', $ownerExport))
        ->assertForbidden();

    // Valuation report history only displays exports belonging to the current admin
    $otherExport = ValuationExport::factory()->completed()->create([
        'user_id' => $otherAdmin->id,
    ]);

    $this->actingAs($ownerAdmin)
        ->get(route('reports.valuation'))
        ->assertOk()
        ->assertSee($ownerExport->uuid)
        ->assertDontSee($otherExport->uuid);
});

test('incomplete or missing valuation exports cannot be downloaded', function () {
    Storage::fake('local');

    $admin = User::factory()->admin()->create();

    $pendingExport = ValuationExport::factory()->create(['user_id' => $admin->id]);
    $processingExport = ValuationExport::factory()->processing()->create(['user_id' => $admin->id]);
    $failedExport = ValuationExport::factory()->failed()->create(['user_id' => $admin->id]);
    $missingFileExport = ValuationExport::factory()->completed()->create(['user_id' => $admin->id]);

    $this->actingAs($admin)->get(route('reports.valuation.exports.download', $pendingExport))->assertNotFound();
    $this->actingAs($admin)->get(route('reports.valuation.exports.download', $processingExport))->assertNotFound();
    $this->actingAs($admin)->get(route('reports.valuation.exports.download', $failedExport))->assertNotFound();
    $this->actingAs($admin)->get(route('reports.valuation.exports.download', $missingFileExport))->assertNotFound();
});

test('queued valuation export job defines retry and timeout policy and marks failed exports safely', function () {
    Storage::fake('local');

    $admin = User::factory()->admin()->create();
    $export = ValuationExport::factory()->create([
        'user_id' => $admin->id,
        'status' => ValuationExportStatus::Pending,
    ]);

    $job = new GenerateValuationPdfExportJob($export->id);

    expect($job->tries)->toBe(3)
        ->and($job->maxExceptions)->toBe(3)
        ->and($job->timeout)->toBe(120)
        ->and($job->failOnTimeout)->toBeTrue()
        ->and($job->backoff())->toBe([10, 30, 60]);

    $failingService = Mockery::mock(ReportExportService::class);
    $failingService->shouldReceive('storeValuationPdf')
        ->once()
        ->andThrow(new RuntimeException('DomPDF rendering exceeded memory limit.'));

    expect(fn () => $job->handle($failingService))
        ->toThrow(RuntimeException::class, 'DomPDF rendering exceeded memory limit.');

    $export->refresh();

    expect($export->status)->toBe(ValuationExportStatus::Failed)
        ->and($export->attempts)->toBe(1)
        ->and($export->failed_at)->not->toBeNull()
        ->and($export->error_message)->toContain('DomPDF rendering exceeded memory limit.')
        ->and($export->file_path)->toBeNull();

    $this->actingAs($admin)
        ->getJson(route('reports.valuation.exports.show', $export))
        ->assertOk()
        ->assertJson([
            'uuid' => $export->uuid,
            'status' => 'failed',
            'status_label' => 'Failed',
            'download_url' => null,
        ]);
});

test('valuation report page displays export history across all lifecycle statuses', function () {
    $admin = User::factory()->admin()->create();

    $pending = ValuationExport::factory()->create(['user_id' => $admin->id]);
    $processing = ValuationExport::factory()->processing()->create(['user_id' => $admin->id]);
    $completed = ValuationExport::factory()->completed()->create(['user_id' => $admin->id]);
    $failed = ValuationExport::factory()->failed('Renderer error')->create(['user_id' => $admin->id]);

    $this->actingAs($admin)
        ->get(route('reports.valuation'))
        ->assertOk()
        ->assertSee('Queued Valuation PDF Exports')
        ->assertSee($pending->uuid)
        ->assertSee('Pending')
        ->assertSee($processing->uuid)
        ->assertSee('Processing')
        ->assertSee($completed->uuid)
        ->assertSee('Completed')
        ->assertSee(route('reports.valuation.exports.download', $completed))
        ->assertSee($failed->uuid)
        ->assertSee('Failed')
        ->assertSee('Renderer error');
});

test('database queue worker processes queued valuation pdf export end to end', function () {
    Storage::fake('local');
    config()->set('queue.default', 'database');

    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create(['name' => 'Fasteners']);

    Product::factory()->create([
        'category_id' => $category->id,
        'name' => 'Stainless Washer M8',
        'sku' => 'FN-WSH-08',
        'purchase_price' => 10.00,
        'selling_price' => 18.00,
        'quantity' => 25,
    ]);

    $this->actingAs($admin)->post(route('reports.valuation.export'), [
        'category_id' => (string) $category->id,
    ])->assertRedirect();

    $export = ValuationExport::query()->firstOrFail();

    expect($export->status)->toBe(ValuationExportStatus::Pending)
        ->and(DB::table('jobs')->count())->toBe(1);

    $this->artisan('queue:work', [
        '--once' => true,
        '--tries' => 3,
    ])->assertExitCode(0);

    $export->refresh();

    expect($export->status)->toBe(ValuationExportStatus::Completed)
        ->and($export->file_path)->not->toBeNull()
        ->and(DB::table('jobs')->count())->toBe(0);

    Storage::disk('local')->assertExists($export->file_path);

    $downloadResponse = $this->actingAs($admin)->get(route('reports.valuation.exports.download', $export));
    $downloadResponse->assertOk();
    expect(substr($downloadResponse->streamedContent(), 0, 5))->toBe('%PDF-');
});

test('transient failure before max tries returns export to pending for retry', function () {
    Storage::fake('local');

    $admin = User::factory()->admin()->create();
    $export = ValuationExport::factory()->create(['user_id' => $admin->id]);

    $queueJob = Mockery::mock(Job::class);
    $queueJob->shouldReceive('attempts')->andReturn(1);

    $job = (new GenerateValuationPdfExportJob($export->id))->setJob($queueJob);

    $failingService = Mockery::mock(ReportExportService::class);
    $failingService->shouldReceive('storeValuationPdf')
        ->once()
        ->andThrow(new RuntimeException('Temporary filesystem lock'));

    expect(fn () => $job->handle($failingService))
        ->toThrow(RuntimeException::class, 'Temporary filesystem lock');

    $export->refresh();

    expect($export->status)->toBe(ValuationExportStatus::Pending)
        ->and($export->attempts)->toBe(1)
        ->and($export->error_message)->toContain('Temporary filesystem lock')
        ->and($export->failed_at)->toBeNull();
});
