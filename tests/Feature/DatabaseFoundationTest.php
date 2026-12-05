<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\StockTransaction;
use App\Models\Supplier;
use App\Models\User;
use App\StockTransactionType;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

test('database schema contains required tables and columns', function () {
    expect(Schema::hasColumns('users', ['id', 'name', 'email', 'is_admin', 'password', 'created_at', 'updated_at']))->toBeTrue();
    expect(Schema::hasColumns('categories', ['id', 'name', 'slug', 'description', 'created_at', 'updated_at']))->toBeTrue();
    expect(Schema::hasColumns('suppliers', ['id', 'name', 'company_name', 'contact_person', 'email', 'phone', 'address', 'notes', 'created_at', 'updated_at']))->toBeTrue();
    expect(Schema::hasColumns('products', [
        'id',
        'category_id',
        'supplier_id',
        'name',
        'sku',
        'description',
        'purchase_price',
        'selling_price',
        'quantity',
        'low_stock_threshold',
        'created_at',
        'updated_at',
    ]))->toBeTrue();
    expect(Schema::hasColumns('stock_transactions', [
        'id',
        'product_id',
        'supplier_id',
        'corrected_transaction_id',
        'type',
        'quantity',
        'reference_number',
        'transaction_date',
        'notes',
        'created_at',
        'updated_at',
    ]))->toBeTrue();
});

test('category, supplier, product, and stock transaction relationships resolve accurately', function () {
    $category = Category::factory()->create(['name' => 'Hardware', 'slug' => 'hardware']);
    $supplier = Supplier::factory()->create(['name' => 'Northwind Supply']);

    $product = Product::factory()->create([
        'category_id' => $category->id,
        'supplier_id' => $supplier->id,
        'sku' => 'HW-1001',
        'quantity' => 25,
    ]);

    $inbound = StockTransaction::factory()->stockIn()->create([
        'product_id' => $product->id,
        'quantity' => 30,
    ]);

    $outbound = StockTransaction::factory()->stockOut()->create([
        'product_id' => $product->id,
        'quantity' => 5,
    ]);

    expect($category->products)->toHaveCount(1)
        ->and($category->products->first()->is($product))->toBeTrue();

    expect($supplier->products)->toHaveCount(1)
        ->and($supplier->products->first()->is($product))->toBeTrue();

    expect($product->category->is($category))->toBeTrue()
        ->and($product->supplier->is($supplier))->toBeTrue()
        ->and($product->stockTransactions)->toHaveCount(2);

    expect($inbound->product->is($product))->toBeTrue()
        ->and($inbound->type)->toBe(StockTransactionType::StockIn)
        ->and($outbound->type)->toBe(StockTransactionType::StockOut);
});

test('admin seeder provisions single administrator from config idempotently', function () {
    config()->set('stockify.admin', [
        'name' => 'Primary Admin',
        'email' => 'owner@stockify.local',
        'password' => 'SecureAdmin#2026',
    ]);

    $this->seed(AdminSeeder::class);
    $this->seed(AdminSeeder::class);

    expect(User::query()->count())->toBe(1);

    $admin = User::query()->where('email', 'owner@stockify.local')->first();

    expect($admin)->not->toBeNull()
        ->and($admin->is_admin)->toBeTrue()
        ->and(Hash::check('SecureAdmin#2026', $admin->password))->toBeTrue();
});

test('stockify:admin command creates and updates the administrator account', function () {
    $this->artisan('stockify:admin', [
        '--name' => 'Console Admin',
        '--email' => 'console@stockify.local',
        '--password' => 'ConsolePass!2026',
    ])->assertSuccessful();

    $admin = User::query()->where('email', 'console@stockify.local')->first();

    expect($admin)->not->toBeNull()
        ->and($admin->name)->toBe('Console Admin')
        ->and($admin->is_admin)->toBeTrue()
        ->and(Hash::check('ConsolePass!2026', $admin->password))->toBeTrue();
});
