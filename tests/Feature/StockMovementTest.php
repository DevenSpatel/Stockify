<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\StockTransaction;
use App\Models\Supplier;
use App\Models\User;
use App\Services\StockMovementService;
use App\StockTransactionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

test('unauthenticated and non-admin users cannot access stock movement or history routes', function () {
    $transaction = StockTransaction::factory()->stockIn()->create();
    $product = $transaction->product;

    $this->get(route('stock-in.index'))->assertRedirect(route('login'));
    $this->post(route('stock-in.store'), ['product_id' => $product->id])->assertRedirect(route('login'));
    $this->get(route('stock-out.index'))->assertRedirect(route('login'));
    $this->post(route('stock-out.store'), ['product_id' => $product->id])->assertRedirect(route('login'));
    $this->get(route('stock-transactions.index'))->assertRedirect(route('login'));
    $this->get(route('stock-transactions.show', $transaction))->assertRedirect(route('login'));

    $nonAdmin = User::factory()->create(['is_admin' => false]);

    $this->actingAs($nonAdmin)
        ->get(route('stock-in.index'))
        ->assertRedirect(route('login'));
    $this->assertGuest();

    $this->actingAs($nonAdmin)
        ->post(route('stock-in.store'), ['product_id' => $product->id, 'quantity' => 5])
        ->assertRedirect(route('login'));
    $this->assertGuest();

    $this->actingAs($nonAdmin)
        ->get(route('stock-transactions.index'))
        ->assertRedirect(route('login'));
    $this->assertGuest();
});

test('stock in increases product quantity and creates exactly one transaction record', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create(['name' => 'Fasteners']);
    $supplier = Supplier::factory()->create(['name' => 'Northwind Supply']);
    $product = Product::factory()->create([
        'category_id' => $category->id,
        'supplier_id' => $supplier->id,
        'name' => 'Hex Bolt M12',
        'sku' => 'HW-BOLT-012',
        'quantity' => 15,
    ]);

    $this->actingAs($admin)
        ->get(route('stock-in.index', ['product_id' => $product->id]))
        ->assertOk()
        ->assertSee('Stock In')
        ->assertSee('Hex Bolt M12')
        ->assertSee('15')
        ->assertSee('Confirm Stock In');

    $response = $this->actingAs($admin)->post(route('stock-in.store'), [
        '_submission_token' => (string) Str::uuid(),
        'product_id' => $product->id,
        'supplier_id' => $supplier->id,
        'quantity' => 25,
        'reference_number' => 'PO-2026-0091',
        'transaction_date' => '2026-12-05T10:30',
        'notes' => 'Morning pallet delivery.',
    ]);

    $response->assertRedirect(route('stock-transactions.index'))
        ->assertSessionHas('status');

    expect($product->refresh()->quantity)->toBe(40)
        ->and(StockTransaction::query()->count())->toBe(1);

    $transaction = StockTransaction::query()->firstOrFail();

    expect($transaction->product_id)->toBe($product->id)
        ->and($transaction->supplier_id)->toBe($supplier->id)
        ->and($transaction->type)->toBe(StockTransactionType::StockIn)
        ->and($transaction->quantity)->toBe(25)
        ->and($transaction->reference_number)->toBe('PO-2026-0091')
        ->and($transaction->transaction_date->format('Y-m-d H:i'))->toBe('2026-12-05 10:30')
        ->and($transaction->notes)->toBe('Morning pallet delivery.');
});

test('stock out decreases product quantity and creates exactly one transaction record', function () {
    $admin = User::factory()->admin()->create();
    $product = Product::factory()->create([
        'name' => 'Insulated Copper Cable',
        'sku' => 'EL-CBL-220',
        'quantity' => 50,
    ]);

    $this->actingAs($admin)
        ->get(route('stock-out.index', ['product_id' => $product->id]))
        ->assertOk()
        ->assertSee('Stock Out')
        ->assertSee('Insulated Copper Cable')
        ->assertSee('50')
        ->assertSee('Confirm Stock Out');

    $response = $this->actingAs($admin)->post(route('stock-out.store'), [
        '_submission_token' => (string) Str::uuid(),
        'product_id' => $product->id,
        'quantity' => 18,
        'reference_number' => 'DSP-2026-0301',
        'transaction_date' => '2026-12-05T14:15',
        'notes' => 'Dispatched to Site B.',
    ]);

    $response->assertRedirect(route('stock-transactions.index'))
        ->assertSessionHas('status');

    expect($product->refresh()->quantity)->toBe(32)
        ->and(StockTransaction::query()->count())->toBe(1);

    $transaction = StockTransaction::query()->firstOrFail();

    expect($transaction->product_id)->toBe($product->id)
        ->and($transaction->supplier_id)->toBeNull()
        ->and($transaction->type)->toBe(StockTransactionType::StockOut)
        ->and($transaction->quantity)->toBe(18)
        ->and($transaction->reference_number)->toBe('DSP-2026-0301')
        ->and($transaction->notes)->toBe('Dispatched to Site B.');
});

test('stock out rejects quantities exceeding available stock without creating a transaction', function () {
    $admin = User::factory()->admin()->create();
    $product = Product::factory()->create([
        'name' => 'Steel Conduit 2m',
        'sku' => 'EL-CND-200',
        'quantity' => 10,
    ]);

    $response = $this->actingAs($admin)
        ->from(route('stock-out.index'))
        ->post(route('stock-out.store'), [
            'product_id' => $product->id,
            'quantity' => 11,
            'reference_number' => 'DSP-OVER-01',
            'transaction_date' => '2026-12-05T15:00',
        ]);

    $response->assertRedirect(route('stock-out.index'))
        ->assertSessionHasErrors('quantity');

    expect($product->refresh()->quantity)->toBe(10)
        ->and(StockTransaction::query()->count())->toBe(0);
});

test('zero, negative, non-integer quantities and invalid product ids are rejected without creating transactions', function () {
    $admin = User::factory()->admin()->create();
    $supplier = Supplier::factory()->create();
    $product = Product::factory()->create([
        'supplier_id' => $supplier->id,
        'quantity' => 20,
    ]);

    // Zero quantity on Stock In and Stock Out
    $this->actingAs($admin)
        ->from(route('stock-in.index'))
        ->post(route('stock-in.store'), [
            'product_id' => $product->id,
            'supplier_id' => $supplier->id,
            'quantity' => 0,
            'transaction_date' => '2026-12-05T09:00',
        ])
        ->assertRedirect(route('stock-in.index'))
        ->assertSessionHasErrors('quantity');

    $this->actingAs($admin)
        ->from(route('stock-out.index'))
        ->post(route('stock-out.store'), [
            'product_id' => $product->id,
            'quantity' => 0,
            'transaction_date' => '2026-12-05T09:00',
        ])
        ->assertRedirect(route('stock-out.index'))
        ->assertSessionHasErrors('quantity');

    // Negative quantity on Stock In and Stock Out
    $this->actingAs($admin)
        ->from(route('stock-in.index'))
        ->post(route('stock-in.store'), [
            'product_id' => $product->id,
            'supplier_id' => $supplier->id,
            'quantity' => -5,
            'transaction_date' => '2026-12-05T09:00',
        ])
        ->assertRedirect(route('stock-in.index'))
        ->assertSessionHasErrors('quantity');

    $this->actingAs($admin)
        ->from(route('stock-out.index'))
        ->post(route('stock-out.store'), [
            'product_id' => $product->id,
            'quantity' => -3,
            'transaction_date' => '2026-12-05T09:00',
        ])
        ->assertRedirect(route('stock-out.index'))
        ->assertSessionHasErrors('quantity');

    // Invalid product IDs on Stock In and Stock Out
    $this->actingAs($admin)
        ->from(route('stock-in.index'))
        ->post(route('stock-in.store'), [
            'product_id' => 999999,
            'supplier_id' => $supplier->id,
            'quantity' => 5,
            'transaction_date' => '2026-12-05T09:00',
        ])
        ->assertRedirect(route('stock-in.index'))
        ->assertSessionHasErrors('product_id');

    $this->actingAs($admin)
        ->from(route('stock-out.index'))
        ->post(route('stock-out.store'), [
            'product_id' => 999999,
            'quantity' => 5,
            'transaction_date' => '2026-12-05T09:00',
        ])
        ->assertRedirect(route('stock-out.index'))
        ->assertSessionHasErrors('product_id');

    expect($product->refresh()->quantity)->toBe(20)
        ->and(StockTransaction::query()->count())->toBe(0);
});

test('failed stock transaction insertion rolls back product quantity changes atomically', function () {
    $supplier = Supplier::factory()->create();
    $product = Product::factory()->create([
        'supplier_id' => $supplier->id,
        'quantity' => 12,
    ]);

    StockTransaction::creating(function (): bool {
        throw new RuntimeException('Simulated persistence failure.');
    });

    try {
        expect(fn () => app(StockMovementService::class)->recordStockIn([
            'product_id' => $product->id,
            'supplier_id' => $supplier->id,
            'quantity' => 10,
            'transaction_date' => '2026-12-05 11:00:00',
        ]))->toThrow(RuntimeException::class, 'Simulated persistence failure.');
    } finally {
        StockTransaction::flushEventListeners();
    }

    expect($product->refresh()->quantity)->toBe(12)
        ->and(StockTransaction::query()->count())->toBe(0);
});

test('multiple sequential stock operations keep product quantities consistent with transaction history', function () {
    $admin = User::factory()->admin()->create();
    $supplier = Supplier::factory()->create();
    $product = Product::factory()->create([
        'supplier_id' => $supplier->id,
        'quantity' => 0,
    ]);

    $this->actingAs($admin)->post(route('stock-in.store'), [
        'product_id' => $product->id,
        'supplier_id' => $supplier->id,
        'quantity' => 100,
        'reference_number' => 'PO-1',
        'transaction_date' => '2026-12-01T08:00',
    ])->assertRedirect(route('stock-transactions.index'));

    $this->actingAs($admin)->post(route('stock-out.store'), [
        'product_id' => $product->id,
        'quantity' => 35,
        'reference_number' => 'SO-1',
        'transaction_date' => '2026-12-02T09:00',
    ])->assertRedirect(route('stock-transactions.index'));

    $this->actingAs($admin)->post(route('stock-in.store'), [
        'product_id' => $product->id,
        'supplier_id' => $supplier->id,
        'quantity' => 15,
        'reference_number' => 'PO-2',
        'transaction_date' => '2026-12-03T10:00',
    ])->assertRedirect(route('stock-transactions.index'));

    $this->actingAs($admin)->post(route('stock-out.store'), [
        'product_id' => $product->id,
        'quantity' => 80,
        'reference_number' => 'SO-2',
        'transaction_date' => '2026-12-04T11:00',
    ])->assertRedirect(route('stock-transactions.index'));

    // Exceeds remaining 0 stock
    $this->actingAs($admin)
        ->from(route('stock-out.index'))
        ->post(route('stock-out.store'), [
            'product_id' => $product->id,
            'quantity' => 1,
            'reference_number' => 'SO-3',
            'transaction_date' => '2026-12-05T12:00',
        ])
        ->assertRedirect(route('stock-out.index'))
        ->assertSessionHasErrors('quantity');

    $netIn = (int) StockTransaction::query()
        ->where('product_id', $product->id)
        ->where('type', StockTransactionType::StockIn)
        ->sum('quantity');
    $netOut = (int) StockTransaction::query()
        ->where('product_id', $product->id)
        ->where('type', StockTransactionType::StockOut)
        ->sum('quantity');

    expect($product->refresh()->quantity)->toBe(0)
        ->and($netIn - $netOut)->toBe(0)
        ->and(StockTransaction::query()->where('product_id', $product->id)->count())->toBe(4);
});

test('duplicate submission token prevents double recording of stock movements', function () {
    $admin = User::factory()->admin()->create();
    $supplier = Supplier::factory()->create();
    $product = Product::factory()->create([
        'supplier_id' => $supplier->id,
        'quantity' => 10,
    ]);

    $token = (string) Str::uuid();

    $this->actingAs($admin)->post(route('stock-in.store'), [
        '_submission_token' => $token,
        'product_id' => $product->id,
        'supplier_id' => $supplier->id,
        'quantity' => 20,
        'transaction_date' => '2026-12-05T10:00',
    ])->assertRedirect(route('stock-transactions.index'));

    $this->actingAs($admin)
        ->from(route('stock-in.index'))
        ->post(route('stock-in.store'), [
            '_submission_token' => $token,
            'product_id' => $product->id,
            'supplier_id' => $supplier->id,
            'quantity' => 20,
            'transaction_date' => '2026-12-05T10:00',
        ])
        ->assertRedirect(route('stock-in.index'))
        ->assertSessionHas('error');

    expect($product->refresh()->quantity)->toBe(30)
        ->and(StockTransaction::query()->count())->toBe(1);
});

test('transaction history search, type filter, date range filter, and pagination work without lazy loading', function () {
    $admin = User::factory()->admin()->create();
    $supplier = Supplier::factory()->create(['name' => 'Apex Logistics']);

    $bolt = Product::factory()->create([
        'supplier_id' => $supplier->id,
        'name' => 'Titanium Hex Bolt',
        'sku' => 'TIT-001',
        'quantity' => 100,
    ]);
    $cable = Product::factory()->create([
        'supplier_id' => $supplier->id,
        'name' => 'Shielded Ethernet Cable',
        'sku' => 'ETH-900',
        'quantity' => 100,
    ]);

    $boltIn = StockTransaction::factory()->stockIn()->create([
        'product_id' => $bolt->id,
        'supplier_id' => $supplier->id,
        'quantity' => 40,
        'reference_number' => 'PO-TIT-1',
        'transaction_date' => '2026-12-01 09:00:00',
        'notes' => 'December opening stock',
    ]);

    $boltOut = StockTransaction::factory()->stockOut()->create([
        'product_id' => $bolt->id,
        'quantity' => 12,
        'reference_number' => 'DSP-TIT-2',
        'transaction_date' => '2026-12-03 16:00:00',
        'notes' => 'Assembly floor issue',
    ]);

    $cableIn = StockTransaction::factory()->stockIn()->create([
        'product_id' => $cable->id,
        'supplier_id' => $supplier->id,
        'quantity' => 60,
        'reference_number' => 'PO-ETH-3',
        'transaction_date' => '2026-12-05 11:30:00',
        'notes' => 'Network rack stock',
    ]);

    Model::preventLazyLoading();

    try {
        // Search by product name
        $this->actingAs($admin)
            ->get(route('stock-transactions.index', ['search' => 'Titanium']))
            ->assertOk()
            ->assertSee('PO-TIT-1')
            ->assertSee('DSP-TIT-2')
            ->assertDontSee('PO-ETH-3');

        // Search by SKU
        $this->actingAs($admin)
            ->get(route('stock-transactions.index', ['search' => 'ETH-900']))
            ->assertOk()
            ->assertSee('PO-ETH-3')
            ->assertDontSee('PO-TIT-1');

        // Filter by type
        $this->actingAs($admin)
            ->get(route('stock-transactions.index', ['type' => 'stock_out']))
            ->assertOk()
            ->assertSee('DSP-TIT-2')
            ->assertDontSee('PO-TIT-1')
            ->assertDontSee('PO-ETH-3');

        // Filter by inclusive date range
        $this->actingAs($admin)
            ->get(route('stock-transactions.index', [
                'date_from' => '2026-12-02',
                'date_to' => '2026-12-04',
            ]))
            ->assertOk()
            ->assertSee('DSP-TIT-2')
            ->assertDontSee('PO-TIT-1')
            ->assertDontSee('PO-ETH-3');

        // View individual transaction details
        $this->actingAs($admin)
            ->get(route('stock-transactions.show', $boltIn))
            ->assertOk()
            ->assertSee('Transaction #'.$boltIn->id)
            ->assertSee('Titanium Hex Bolt')
            ->assertSee('TIT-001')
            ->assertSee('Apex Logistics')
            ->assertSee('PO-TIT-1')
            ->assertSee('December opening stock');

        $this->actingAs($admin)
            ->get(route('stock-transactions.show', $boltOut))
            ->assertOk()
            ->assertSee('DSP-TIT-2')
            ->assertSee('Assembly floor issue');
    } finally {
        Model::preventLazyLoading(false);
    }

    expect($cableIn->exists)->toBeTrue();
});

test('transaction history paginates results and preserves filter query strings', function () {
    $admin = User::factory()->admin()->create();
    $product = Product::factory()->create([
        'name' => 'Paginated Bearing',
        'sku' => 'PGB-500',
    ]);

    foreach (range(1, 13) as $index) {
        StockTransaction::factory()->stockIn()->create([
            'product_id' => $product->id,
            'quantity' => $index,
            'reference_number' => sprintf('PO-PAGE-%02d', $index),
            'transaction_date' => now()->subDays(15 - $index),
        ]);
    }

    $this->actingAs($admin)
        ->get(route('stock-transactions.index', [
            'search' => 'PGB-500',
            'type' => 'stock_in',
        ]))
        ->assertOk()
        ->assertSee('PO-PAGE-13')
        ->assertSee('PO-PAGE-04')
        ->assertDontSee('PO-PAGE-03')
        ->assertSee('page=2')
        ->assertSee('search=PGB-500')
        ->assertSee('type=stock_in');

    $this->actingAs($admin)
        ->get(route('stock-transactions.index', [
            'search' => 'PGB-500',
            'type' => 'stock_in',
            'page' => 2,
        ]))
        ->assertOk()
        ->assertSee('PO-PAGE-03')
        ->assertSee('PO-PAGE-01')
        ->assertDontSee('PO-PAGE-13');
});

test('historical transactions cannot be edited or deleted and support compensating movements', function () {
    $admin = User::factory()->admin()->create();
    $supplier = Supplier::factory()->create();
    $product = Product::factory()->create([
        'supplier_id' => $supplier->id,
        'name' => 'Safety Helmet',
        'sku' => 'SF-HLM-10',
        'quantity' => 50,
    ]);

    $original = StockTransaction::factory()->stockIn()->create([
        'product_id' => $product->id,
        'supplier_id' => $supplier->id,
        'quantity' => 50,
        'reference_number' => 'PO-ERR-01',
    ]);

    expect(Route::has('stock-transactions.edit'))->toBeFalse()
        ->and(Route::has('stock-transactions.update'))->toBeFalse()
        ->and(Route::has('stock-transactions.destroy'))->toBeFalse();

    expect(fn () => $original->update(['quantity' => 10]))
        ->toThrow(LogicException::class, 'Historical stock transactions cannot be modified.');

    expect(fn () => $original->delete())
        ->toThrow(LogicException::class, 'Historical stock transactions cannot be deleted.');

    // Compensating movement without explanation notes must fail validation
    $this->actingAs($admin)
        ->from(route('stock-out.index', ['product_id' => $product->id, 'correcting' => $original->id]))
        ->post(route('stock-out.store'), [
            'product_id' => $product->id,
            'corrected_transaction_id' => $original->id,
            'quantity' => 5,
            'reference_number' => 'CORR-TXN-'.$original->id,
            'transaction_date' => '2026-12-05T16:00',
            'notes' => '',
        ])
        ->assertSessionHasErrors('notes');

    // Compensating movement with explanation succeeds and links to original transaction
    $this->actingAs($admin)
        ->post(route('stock-out.store'), [
            'product_id' => $product->id,
            'corrected_transaction_id' => $original->id,
            'quantity' => 5,
            'reference_number' => 'CORR-TXN-'.$original->id,
            'transaction_date' => '2026-12-05T16:05',
            'notes' => 'Over-counted 5 units on initial receiving tally.',
        ])
        ->assertRedirect(route('stock-transactions.index'))
        ->assertSessionHas('status');

    expect($product->refresh()->quantity)->toBe(45)
        ->and($original->refresh()->quantity)->toBe(50)
        ->and($original->compensatingTransactions()->count())->toBe(1);

    $this->actingAs($admin)
        ->get(route('stock-transactions.show', $original))
        ->assertOk()
        ->assertSee('Recorded Compensating Movements')
        ->assertSee('Over-counted 5 units on initial receiving tally.');

    // Product with transaction history remains protected from deletion and displays updated stock
    $this->actingAs($admin)
        ->delete(route('products.destroy', $product))
        ->assertRedirect(route('products.index'))
        ->assertSessionHas('error');

    $this->actingAs($admin)
        ->get(route('products.show', $product))
        ->assertOk()
        ->assertSee('45')
        ->assertSee('Recent Stock Movements')
        ->assertSee('PO-ERR-01');
});
