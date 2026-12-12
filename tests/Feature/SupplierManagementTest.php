<?php

use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('unauthenticated users cannot access supplier management routes', function () {
    $supplier = Supplier::factory()->create();

    $this->get(route('suppliers.index'))->assertRedirect(route('login'));
    $this->get(route('suppliers.create'))->assertRedirect(route('login'));
    $this->post(route('suppliers.store'), ['name' => 'Apex'])->assertRedirect(route('login'));
    $this->get(route('suppliers.show', $supplier))->assertRedirect(route('login'));
    $this->get(route('suppliers.edit', $supplier))->assertRedirect(route('login'));
    $this->put(route('suppliers.update', $supplier), ['name' => 'Updated'])->assertRedirect(route('login'));
    $this->delete(route('suppliers.destroy', $supplier))->assertRedirect(route('login'));
    $this->patch(route('suppliers.restore', $supplier))->assertRedirect(route('login'));
});

test('non-admin users cannot access supplier management routes', function () {
    $user = User::factory()->create(['is_admin' => false]);

    $this->actingAs($user)
        ->get(route('suppliers.index'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('administrator can view suppliers index and detail pages', function () {
    $admin = User::factory()->admin()->create();
    $supplier = Supplier::factory()->create([
        'name' => 'Northwind Logistics',
        'company_name' => 'Northwind Supply Corp',
        'email' => 'orders@northwind.example',
        'phone' => '+1-555-301-9900',
        'address' => '450 Harbor Blvd, Seattle, WA',
    ]);

    $this->actingAs($admin)
        ->get(route('suppliers.index'))
        ->assertOk()
        ->assertSee('Suppliers')
        ->assertSee('Northwind Logistics')
        ->assertSee('Northwind Supply Corp')
        ->assertSee('orders@northwind.example');

    $this->actingAs($admin)
        ->get(route('suppliers.show', $supplier))
        ->assertOk()
        ->assertSee('Northwind Logistics')
        ->assertSee('Northwind Supply Corp')
        ->assertSee('+1-555-301-9900')
        ->assertSee('450 Harbor Blvd, Seattle, WA');
});

test('administrator can create a supplier', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('suppliers.create'))
        ->assertOk()
        ->assertSee('Add Supplier');

    $response = $this->actingAs($admin)->post(route('suppliers.store'), [
        'name' => 'Beacon Industrial',
        'company_name' => 'Beacon Industrial LLC',
        'contact_person' => 'Elena Vance',
        'email' => 'Purchasing@Beacon.example',
        'phone' => '(555) 890-1234',
        'address' => '78 Warehouse Way, Austin, TX',
        'notes' => 'Net 30 payment terms.',
    ]);

    $response->assertRedirect(route('suppliers.index'))
        ->assertSessionHas('status');

    $supplier = Supplier::query()->where('name', 'Beacon Industrial')->first();

    expect($supplier)->not->toBeNull()
        ->and($supplier->company_name)->toBe('Beacon Industrial LLC')
        ->and($supplier->contact_person)->toBe('Elena Vance')
        ->and($supplier->email)->toBe('purchasing@beacon.example')
        ->and($supplier->phone)->toBe('(555) 890-1234')
        ->and($supplier->address)->toBe('78 Warehouse Way, Austin, TX')
        ->and($supplier->notes)->toBe('Net 30 payment terms.');
});

test('administrator can update an existing supplier', function () {
    $admin = User::factory()->admin()->create();
    $supplier = Supplier::factory()->create([
        'name' => 'Cascade Metals',
        'company_name' => 'Cascade Corp',
        'email' => 'sales@cascade.example',
        'phone' => '+1-555-100-2000',
    ]);

    $this->actingAs($admin)
        ->get(route('suppliers.edit', $supplier))
        ->assertOk()
        ->assertSee('Edit Supplier')
        ->assertSee('Cascade Metals');

    $this->actingAs($admin)
        ->put(route('suppliers.update', $supplier), [
            'name' => 'Cascade Precision Metals',
            'company_name' => 'Cascade Precision LLC',
            'email' => 'dispatch@cascade.example',
            'phone' => '+1 555 444 7788',
            'address' => '900 Foundry Rd, Portland, OR',
        ])
        ->assertRedirect(route('suppliers.index'))
        ->assertSessionHas('status');

    $supplier->refresh();

    expect($supplier->name)->toBe('Cascade Precision Metals')
        ->and($supplier->company_name)->toBe('Cascade Precision LLC')
        ->and($supplier->email)->toBe('dispatch@cascade.example')
        ->and($supplier->phone)->toBe('+1 555 444 7788')
        ->and($supplier->address)->toBe('900 Foundry Rd, Portland, OR');
});

test('administrator can archive and restore suppliers while preserving linked products and filtering by status', function () {
    $admin = User::factory()->admin()->create();
    $activeSupplier = Supplier::factory()->create(['name' => 'Active Vendor']);
    $supplier = Supplier::factory()->create(['name' => 'Primary Steel Co', 'email' => 'steel@example.com']);
    $product = Product::factory()->create(['supplier_id' => $supplier->id, 'name' => 'Steel Beam']);

    $this->actingAs($admin)
        ->delete(route('suppliers.destroy', $supplier))
        ->assertRedirect(route('suppliers.index'))
        ->assertSessionHas('status');

    expect(Supplier::query()->find($supplier->id))->toBeNull()
        ->and(Supplier::withTrashed()->find($supplier->id)?->trashed())->toBeTrue()
        ->and($product->refresh()->supplier_id)->toBe($supplier->id)
        ->and($product->supplier?->name)->toBe('Primary Steel Co');

    // All filter keeps archived suppliers visible with Archived badge and Restore action
    $this->actingAs($admin)
        ->get(route('suppliers.index'))
        ->assertOk()
        ->assertSee('Active Vendor')
        ->assertSee('Primary Steel Co')
        ->assertSee('Archived')
        ->assertSee('Restore');

    // Active filter hides archived suppliers
    $this->actingAs($admin)
        ->get(route('suppliers.index', ['status' => 'active']))
        ->assertOk()
        ->assertSee('Active Vendor')
        ->assertDontSee('Primary Steel Co');

    // Archived filter shows only archived suppliers
    $this->actingAs($admin)
        ->get(route('suppliers.index', ['status' => 'archived']))
        ->assertOk()
        ->assertSee('Primary Steel Co')
        ->assertDontSee('Active Vendor');

    // Archived supplier detail page remains accessible with Restore button
    $this->actingAs($admin)
        ->get(route('suppliers.show', $supplier))
        ->assertOk()
        ->assertSee('Primary Steel Co')
        ->assertSee('Archived')
        ->assertSee('Restore Supplier');

    // Creating a new supplier with the same email as an archived supplier is rejected
    $this->actingAs($admin)
        ->from(route('suppliers.create'))
        ->followingRedirects()
        ->post(route('suppliers.store'), [
            'name' => 'Duplicate Email Vendor',
            'email' => 'STEEL@example.com',
        ])
        ->assertOk()
        ->assertSee('A supplier with this email address already exists.');

    // Restore supplier
    $this->actingAs($admin)
        ->patch(route('suppliers.restore', $supplier))
        ->assertRedirect(route('suppliers.index'))
        ->assertSessionHas('status');

    expect(Supplier::query()->find($supplier->id))->not->toBeNull()
        ->and($supplier->refresh()->trashed())->toBeFalse();
});

test('supplier search filters by name, company, email, or phone', function () {
    $admin = User::factory()->admin()->create();

    Supplier::factory()->create([
        'name' => 'Meridian Goods',
        'company_name' => 'Meridian Holdings',
        'email' => 'hello@meridian.example',
        'phone' => '+1-555-777-8888',
    ]);

    Supplier::factory()->create([
        'name' => 'Summit Freight',
        'company_name' => 'Summit Group',
        'email' => 'ops@summit.example',
        'phone' => '+1-555-222-3333',
    ]);

    $this->actingAs($admin)
        ->get(route('suppliers.index', ['search' => 'Meridian Holdings']))
        ->assertOk()
        ->assertSee('Meridian Goods')
        ->assertDontSee('Summit Freight');

    $this->actingAs($admin)
        ->get(route('suppliers.index', ['search' => 'ops@summit.example']))
        ->assertOk()
        ->assertSee('Summit Freight')
        ->assertDontSee('Meridian Goods');
});

test('supplier listing paginates results accurately', function () {
    $admin = User::factory()->admin()->create();

    foreach (range(1, 14) as $index) {
        Supplier::factory()->create([
            'name' => sprintf('Vendor %02d', $index),
        ]);
    }

    $this->actingAs($admin)
        ->get(route('suppliers.index'))
        ->assertOk()
        ->assertSee('Vendor 01')
        ->assertSee('Vendor 10')
        ->assertDontSee('Vendor 11');

    $this->actingAs($admin)
        ->get(route('suppliers.index', ['page' => 2]))
        ->assertOk()
        ->assertSee('Vendor 11')
        ->assertSee('Vendor 14')
        ->assertDontSee('Vendor 01');
});

test('supplier forms validate required fields, email, phone, and duplicate records', function () {
    $admin = User::factory()->admin()->create();

    $existing = Supplier::factory()->create([
        'name' => 'Pacific Hardware',
        'company_name' => 'Pacific Supply Inc',
        'email' => 'contact@pacific.example',
        'phone' => '+1-555-900-1000',
    ]);

    // Missing name, invalid email, invalid phone
    $this->actingAs($admin)
        ->from(route('suppliers.create'))
        ->followingRedirects()
        ->post(route('suppliers.store'), [
            'name' => '',
            'email' => 'invalid-email',
            'phone' => 'not-a-phone-123',
        ])
        ->assertOk()
        ->assertSee('The supplier name is required.')
        ->assertSee('Please enter a valid email address.')
        ->assertSee('Please enter a valid phone number');

    // Duplicate email
    $this->actingAs($admin)
        ->from(route('suppliers.create'))
        ->followingRedirects()
        ->post(route('suppliers.store'), [
            'name' => 'Different Vendor',
            'email' => 'CONTACT@pacific.example',
        ])
        ->assertOk()
        ->assertSee('A supplier with this email address already exists.');

    // Duplicate name + company_name combination
    $this->actingAs($admin)
        ->from(route('suppliers.create'))
        ->followingRedirects()
        ->post(route('suppliers.store'), [
            'name' => 'pacific hardware',
            'company_name' => 'pacific supply inc',
            'email' => 'other@pacific.example',
        ])
        ->assertOk()
        ->assertSee('A supplier with this name and company name already exists.');

    // Updating with same values succeeds (ignores self)
    $this->actingAs($admin)
        ->put(route('suppliers.update', $existing), [
            'name' => 'Pacific Hardware',
            'company_name' => 'Pacific Supply Inc',
            'email' => 'contact@pacific.example',
            'phone' => '+1-555-900-1000',
        ])
        ->assertRedirect(route('suppliers.index'))
        ->assertSessionHas('status');
});

test('missing supplier records are handled gracefully with 404 response', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get('/suppliers/999999')
        ->assertNotFound()
        ->assertSee('The requested record could not be found');

    $this->actingAs($admin)
        ->get('/suppliers/999999/edit')
        ->assertNotFound();
});
