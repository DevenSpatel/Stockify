<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\StockTransaction;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('unauthenticated users cannot access product management routes', function () {
    $product = Product::factory()->create();

    $this->get(route('products.index'))->assertRedirect(route('login'));
    $this->get(route('products.create'))->assertRedirect(route('login'));
    $this->post(route('products.store'), ['name' => 'Hex Bolt'])->assertRedirect(route('login'));
    $this->get(route('products.show', $product))->assertRedirect(route('login'));
    $this->get(route('products.edit', $product))->assertRedirect(route('login'));
    $this->put(route('products.update', $product), ['name' => 'Updated Bolt'])->assertRedirect(route('login'));
    $this->delete(route('products.destroy', $product))->assertRedirect(route('login'));
    $this->patch(route('products.restore', $product))->assertRedirect(route('login'));
});

test('non-admin users cannot access product management routes', function () {
    $user = User::factory()->create(['is_admin' => false]);

    $this->actingAs($user)
        ->get(route('products.index'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('administrator can view products index and empty state when no products exist', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('products.index'))
        ->assertOk()
        ->assertSee('Products')
        ->assertSee('No products added yet');
});

test('product listing displays actual database records and avoids lazy loading', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create(['name' => 'Fasteners']);
    $supplier = Supplier::factory()->create(['name' => 'Northwind Supply']);

    Product::factory()->create([
        'category_id' => $category->id,
        'supplier_id' => $supplier->id,
        'name' => 'Galvanized Hex Bolt M10',
        'sku' => 'HW-BOLT-010',
        'purchase_price' => 12.50,
        'selling_price' => 19.75,
        'quantity' => 42,
    ]);

    Model::preventLazyLoading();

    try {
        $this->actingAs($admin)
            ->get(route('products.index'))
            ->assertOk()
            ->assertSee('HW-BOLT-010')
            ->assertSee('Galvanized Hex Bolt M10')
            ->assertSee('Fasteners')
            ->assertSee('Northwind Supply')
            ->assertSee('₹12.50')
            ->assertSee('₹19.75')
            ->assertSee('42');
    } finally {
        Model::preventLazyLoading(false);
    }
});

test('administrator can create a product with zero initial quantity and valid relationships', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create(['name' => 'Electrical']);
    $supplier = Supplier::factory()->create(['name' => 'Volt Distribution']);

    $this->actingAs($admin)
        ->get(route('products.create'))
        ->assertOk()
        ->assertSee('Add Product')
        ->assertSee('Electrical')
        ->assertSee('Volt Distribution')
        ->assertSee('STK-')
        ->assertDontSee('name="quantity"', false);

    $response = $this->actingAs($admin)->post(route('products.store'), [
        'name' => 'Copper Terminal Block',
        'sku' => 'EL-CTB-100',
        'category_id' => $category->id,
        'supplier_id' => $supplier->id,
        'description' => '12-way insulated brass terminal strip.',
        'purchase_price' => '4.25',
        'selling_price' => '8.90',
    ]);

    $response->assertRedirect(route('products.index'))
        ->assertSessionHas('status');

    $product = Product::query()->where('sku', 'EL-CTB-100')->first();

    expect($product)->not->toBeNull()
        ->and($product->name)->toBe('Copper Terminal Block')
        ->and($product->category->is($category))->toBeTrue()
        ->and($product->supplier->is($supplier))->toBeTrue()
        ->and($product->description)->toBe('12-way insulated brass terminal strip.')
        ->and((string) $product->purchase_price)->toBe('4.25')
        ->and((string) $product->selling_price)->toBe('8.90')
        ->and($product->quantity)->toBe(0);
});

test('product detail page displays full metadata and timestamps', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create(['name' => 'Packaging']);
    $supplier = Supplier::factory()->create(['name' => 'BoxWorks Co']);

    $product = Product::factory()->create([
        'category_id' => $category->id,
        'supplier_id' => $supplier->id,
        'name' => 'Corrugated Carton 18x12',
        'sku' => 'PKG-1812-A',
        'description' => 'Double-wall shipping carton for heavy hardware.',
        'purchase_price' => 2.10,
        'selling_price' => 4.50,
        'quantity' => 120,
    ]);

    $this->actingAs($admin)
        ->get(route('products.show', $product))
        ->assertOk()
        ->assertSee('Corrugated Carton 18x12')
        ->assertSee('PKG-1812-A')
        ->assertSee('Packaging')
        ->assertSee('BoxWorks Co')
        ->assertSee('Double-wall shipping carton for heavy hardware.')
        ->assertSee('₹2.10')
        ->assertSee('₹4.50')
        ->assertSee('120')
        ->assertSee('Created Date')
        ->assertSee('Last Updated')
        ->assertSee($product->created_at->format('M j, Y'));
});

test('administrator can update an existing product', function () {
    $admin = User::factory()->admin()->create();
    $oldCategory = Category::factory()->create(['name' => 'Tools']);
    $newCategory = Category::factory()->create(['name' => 'Safety']);
    $oldSupplier = Supplier::factory()->create(['name' => 'Alpha Supply']);
    $newSupplier = Supplier::factory()->create(['name' => 'Beta Supply']);

    $product = Product::factory()->create([
        'category_id' => $oldCategory->id,
        'supplier_id' => $oldSupplier->id,
        'name' => 'Work Gloves',
        'sku' => 'SF-GLV-01',
        'description' => 'Standard cotton gloves.',
        'purchase_price' => 3.00,
        'selling_price' => 6.00,
        'quantity' => 25,
    ]);

    $this->actingAs($admin)
        ->get(route('products.edit', $product))
        ->assertOk()
        ->assertSee('Edit Product')
        ->assertSee('Work Gloves')
        ->assertDontSee('name="quantity"', false);

    $this->actingAs($admin)
        ->put(route('products.update', $product), [
            'name' => 'Nitrile Coated Work Gloves',
            'sku' => 'SF-GLV-01',
            'category_id' => $newCategory->id,
            'supplier_id' => $newSupplier->id,
            'description' => 'Grip-coated industrial safety gloves.',
            'purchase_price' => '3.75',
            'selling_price' => '7.50',
        ])
        ->assertRedirect(route('products.index'))
        ->assertSessionHas('status');

    $product->refresh();

    expect($product->name)->toBe('Nitrile Coated Work Gloves')
        ->and($product->sku)->toBe('SF-GLV-01')
        ->and($product->category_id)->toBe($newCategory->id)
        ->and($product->supplier_id)->toBe($newSupplier->id)
        ->and($product->description)->toBe('Grip-coated industrial safety gloves.')
        ->and((string) $product->purchase_price)->toBe('3.75')
        ->and((string) $product->selling_price)->toBe('7.50')
        ->and($product->quantity)->toBe(25);
});

test('quantity cannot be modified through product creation or edit requests and cannot be negative', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create();
    $supplier = Supplier::factory()->create();

    $this->actingAs($admin)->post(route('products.store'), [
        'name' => 'Tamper Check Valve',
        'sku' => 'TCV-001',
        'category_id' => $category->id,
        'supplier_id' => $supplier->id,
        'purchase_price' => '15.00',
        'selling_price' => '25.00',
        'quantity' => 500,
    ])->assertRedirect(route('products.index'));

    $created = Product::query()->where('sku', 'TCV-001')->firstOrFail();
    expect($created->quantity)->toBe(0);

    $created->forceFill(['quantity' => 18])->save();

    $this->actingAs($admin)->put(route('products.update', $created), [
        'name' => 'Tamper Check Valve Updated',
        'sku' => 'TCV-001',
        'category_id' => $category->id,
        'supplier_id' => $supplier->id,
        'purchase_price' => '16.00',
        'selling_price' => '27.00',
        'quantity' => 999,
    ])->assertRedirect(route('products.index'));

    expect($created->refresh()->quantity)->toBe(18);

    expect(fn () => Product::factory()->create(['quantity' => -1]))
        ->toThrow(InvalidArgumentException::class, 'Product quantity cannot be negative.');
});

test('administrator can archive and restore a zero-stock product and filter by status', function () {
    $admin = User::factory()->admin()->create();
    $activeProduct = Product::factory()->create(['name' => 'Active Bolt', 'sku' => 'ACT-001', 'quantity' => 5]);
    $product = Product::factory()->create(['name' => 'Discontinued Gasket', 'sku' => 'DSC-001', 'quantity' => 0]);

    StockTransaction::factory()->stockIn()->create(['product_id' => $product->id, 'quantity' => 10]);
    StockTransaction::factory()->stockOut()->create(['product_id' => $product->id, 'quantity' => 10]);

    $this->actingAs($admin)
        ->delete(route('products.destroy', $product))
        ->assertRedirect(route('products.index'))
        ->assertSessionHas('status');

    expect(Product::query()->find($product->id))->toBeNull()
        ->and(Product::withTrashed()->find($product->id)?->trashed())->toBeTrue();

    // All filter keeps archived products visible with Archived badge and Restore action
    $this->actingAs($admin)
        ->get(route('products.index'))
        ->assertOk()
        ->assertSee('Active Bolt')
        ->assertSee('Discontinued Gasket')
        ->assertSee('Archived')
        ->assertSee('Restore');

    // Active filter hides archived products
    $this->actingAs($admin)
        ->get(route('products.index', ['status' => 'active']))
        ->assertOk()
        ->assertSee('Active Bolt')
        ->assertDontSee('Discontinued Gasket');

    // Archived filter shows only archived products
    $this->actingAs($admin)
        ->get(route('products.index', ['status' => 'archived']))
        ->assertOk()
        ->assertSee('Discontinued Gasket')
        ->assertDontSee('Active Bolt');

    // Archived product detail page remains accessible with Restore action
    $this->actingAs($admin)
        ->get(route('products.show', $product))
        ->assertOk()
        ->assertSee('Discontinued Gasket')
        ->assertSee('Archived')
        ->assertSee('Restore Product');

    // Restore product
    $this->actingAs($admin)
        ->patch(route('products.restore', $product))
        ->assertRedirect(route('products.index'))
        ->assertSessionHas('status');

    expect(Product::query()->find($product->id))->not->toBeNull()
        ->and($product->refresh()->trashed())->toBeFalse();
});

test('administrator cannot archive a product that still has remaining stock', function () {
    $admin = User::factory()->admin()->create();
    $product = Product::factory()->create(['name' => 'Hydraulic Hose', 'quantity' => 10]);
    StockTransaction::factory()->stockIn()->create(['product_id' => $product->id, 'quantity' => 10]);

    $response = $this->actingAs($admin)
        ->delete(route('products.destroy', $product));

    $response->assertRedirect(route('products.index'))
        ->assertSessionHas('error');

    expect(session('error'))->toContain('Hydraulic Hose')
        ->and(session('error'))->toContain('10 units in stock')
        ->and(Product::query()->find($product->id))->not->toBeNull();

    $this->actingAs($admin)
        ->get(route('products.show', $product))
        ->assertOk()
        ->assertSee('cannot be archived until its stock quantity reaches zero');
});

test('sku uniqueness is preserved across archived products and cannot be assigned to archived suppliers', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create();
    $activeSupplier = Supplier::factory()->create();
    $archivedSupplier = Supplier::factory()->create();
    $archivedSupplier->delete();

    $archivedProduct = Product::factory()->create([
        'category_id' => $category->id,
        'supplier_id' => $activeSupplier->id,
        'sku' => 'ARC-SKU-100',
        'quantity' => 0,
    ]);
    $archivedProduct->delete();

    // Cannot create a new product reusing an archived product SKU (case-insensitive)
    $this->actingAs($admin)
        ->from(route('products.create'))
        ->followingRedirects()
        ->post(route('products.store'), [
            'name' => 'Replacement Part',
            'sku' => 'arc-sku-100',
            'category_id' => $category->id,
            'supplier_id' => $activeSupplier->id,
            'purchase_price' => '10.00',
            'selling_price' => '15.00',
        ])
        ->assertOk()
        ->assertSee('A product with this SKU already exists.');

    // Cannot create a new product assigned to an archived supplier
    $this->actingAs($admin)
        ->from(route('products.create'))
        ->followingRedirects()
        ->post(route('products.store'), [
            'name' => 'Vendor Blocked Part',
            'sku' => 'NEW-SKU-200',
            'category_id' => $category->id,
            'supplier_id' => $archivedSupplier->id,
            'purchase_price' => '10.00',
            'selling_price' => '15.00',
        ])
        ->assertOk()
        ->assertSee('The selected supplier does not exist.');
});

test('product forms validate required fields, sku uniqueness, existing category and supplier, and non-negative prices', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create();
    $supplier = Supplier::factory()->create();

    $existing = Product::factory()->create([
        'category_id' => $category->id,
        'supplier_id' => $supplier->id,
        'sku' => 'UNQ-100',
    ]);

    // Missing required fields and negative prices
    $this->actingAs($admin)
        ->from(route('products.create'))
        ->followingRedirects()
        ->post(route('products.store'), [
            'name' => '',
            'sku' => '',
            'category_id' => '',
            'supplier_id' => '',
            'purchase_price' => '-5.00',
            'selling_price' => '-1.50',
        ])
        ->assertOk()
        ->assertSee('The product name is required.')
        ->assertSee('The SKU is required.')
        ->assertSee('Please select a category.')
        ->assertSee('Please select a supplier.')
        ->assertSee('The purchase price cannot be negative.')
        ->assertSee('The selling price cannot be negative.');

    // Nonexistent category and supplier + case-insensitive duplicate SKU
    $this->actingAs($admin)
        ->from(route('products.create'))
        ->followingRedirects()
        ->post(route('products.store'), [
            'name' => 'Valid Name',
            'sku' => 'unq-100',
            'category_id' => 999999,
            'supplier_id' => 999999,
            'purchase_price' => '10.00',
            'selling_price' => '15.00',
        ])
        ->assertOk()
        ->assertSee('A product with this SKU already exists.')
        ->assertSee('The selected category does not exist.')
        ->assertSee('The selected supplier does not exist.');

    // Duplicate SKU on update rejected against another product
    $other = Product::factory()->create([
        'category_id' => $category->id,
        'supplier_id' => $supplier->id,
        'sku' => 'UNQ-200',
    ]);

    $this->actingAs($admin)
        ->from(route('products.edit', $other))
        ->followingRedirects()
        ->put(route('products.update', $other), [
            'name' => 'Other Product',
            'sku' => $existing->sku,
            'category_id' => $category->id,
            'supplier_id' => $supplier->id,
            'purchase_price' => '10.00',
            'selling_price' => '15.00',
        ])
        ->assertOk()
        ->assertSee('A product with this SKU already exists.');
});

test('product search filters by product name and sku', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create();
    $supplier = Supplier::factory()->create();

    Product::factory()->create([
        'category_id' => $category->id,
        'supplier_id' => $supplier->id,
        'name' => 'Stainless Washer M8',
        'sku' => 'WSH-800',
    ]);

    Product::factory()->create([
        'category_id' => $category->id,
        'supplier_id' => $supplier->id,
        'name' => 'Rubber Grommet Pack',
        'sku' => 'GRM-250',
    ]);

    $this->actingAs($admin)
        ->get(route('products.index', ['search' => 'Washer']))
        ->assertOk()
        ->assertSee('Stainless Washer M8')
        ->assertDontSee('Rubber Grommet Pack');

    $this->actingAs($admin)
        ->get(route('products.index', ['search' => 'GRM-250']))
        ->assertOk()
        ->assertSee('Rubber Grommet Pack')
        ->assertDontSee('Stainless Washer M8');
});

test('product listing filters by category, supplier, and combined filters', function () {
    $admin = User::factory()->admin()->create();
    $hardware = Category::factory()->create(['name' => 'Hardware']);
    $lighting = Category::factory()->create(['name' => 'Lighting']);
    $acme = Supplier::factory()->create(['name' => 'Acme Industrial']);
    $beacon = Supplier::factory()->create(['name' => 'Beacon Goods']);

    Product::factory()->create([
        'category_id' => $hardware->id,
        'supplier_id' => $acme->id,
        'name' => 'Steel Anchor Bolt',
        'sku' => 'HW-ACME-01',
    ]);

    Product::factory()->create([
        'category_id' => $hardware->id,
        'supplier_id' => $beacon->id,
        'name' => 'Brass Anchor Bolt',
        'sku' => 'HW-BEAC-02',
    ]);

    Product::factory()->create([
        'category_id' => $lighting->id,
        'supplier_id' => $acme->id,
        'name' => 'LED Highbay Fixture',
        'sku' => 'LT-ACME-03',
    ]);

    // Category filter only
    $this->actingAs($admin)
        ->get(route('products.index', ['category_id' => $hardware->id]))
        ->assertOk()
        ->assertSee('Steel Anchor Bolt')
        ->assertSee('Brass Anchor Bolt')
        ->assertDontSee('LED Highbay Fixture');

    // Supplier filter only
    $this->actingAs($admin)
        ->get(route('products.index', ['supplier_id' => $acme->id]))
        ->assertOk()
        ->assertSee('Steel Anchor Bolt')
        ->assertSee('LED Highbay Fixture')
        ->assertDontSee('Brass Anchor Bolt');

    // Combined search + category + supplier filters
    $this->actingAs($admin)
        ->get(route('products.index', [
            'search' => 'Anchor',
            'category_id' => $hardware->id,
            'supplier_id' => $beacon->id,
        ]))
        ->assertOk()
        ->assertSee('Brass Anchor Bolt')
        ->assertDontSee('Steel Anchor Bolt')
        ->assertDontSee('LED Highbay Fixture');
});

test('product listing paginates results and preserves search and filter parameters', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create(['name' => 'Bearings']);
    $otherCategory = Category::factory()->create(['name' => 'Seals']);
    $supplier = Supplier::factory()->create(['name' => 'Precision Parts']);

    foreach (range(1, 14) as $index) {
        Product::factory()->create([
            'category_id' => $category->id,
            'supplier_id' => $supplier->id,
            'name' => sprintf('Precision Bearing %02d', $index),
            'sku' => sprintf('BRG-%03d', $index),
        ]);
    }

    Product::factory()->create([
        'category_id' => $otherCategory->id,
        'supplier_id' => $supplier->id,
        'name' => 'Precision Seal 99',
        'sku' => 'SEL-099',
    ]);

    $response = $this->actingAs($admin)
        ->get(route('products.index', [
            'search' => 'Precision',
            'category_id' => $category->id,
            'supplier_id' => $supplier->id,
        ]));

    $response->assertOk()
        ->assertSee('Precision Bearing 01')
        ->assertSee('Precision Bearing 10')
        ->assertDontSee('Precision Bearing 11')
        ->assertDontSee('Precision Seal 99')
        ->assertSee('page=2')
        ->assertSee('search=Precision')
        ->assertSee('category_id='.$category->id)
        ->assertSee('supplier_id='.$supplier->id);

    $this->actingAs($admin)
        ->get(route('products.index', [
            'search' => 'Precision',
            'category_id' => $category->id,
            'supplier_id' => $supplier->id,
            'page' => 2,
        ]))
        ->assertOk()
        ->assertSee('Precision Bearing 11')
        ->assertSee('Precision Bearing 14')
        ->assertDontSee('Precision Bearing 01')
        ->assertDontSee('Precision Seal 99');
});

test('missing product records are handled gracefully with 404 response', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get('/products/999999')
        ->assertNotFound()
        ->assertSee('The requested record could not be found');

    $this->actingAs($admin)
        ->get('/products/999999/edit')
        ->assertNotFound();
});
