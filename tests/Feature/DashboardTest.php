<?php

use App\Models\Category;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('authenticated administrator sees inventory overview dashboard with navigation and empty states', function () {
    $admin = User::factory()->admin()->create([
        'name' => 'Stockify Admin',
        'email' => 'admin@stockify.local',
    ]);

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Inventory Overview')
        ->assertSee('Key Inventory Metrics')
        ->assertSee('No low-stock products')
        ->assertSee('No stock movements logged')
        ->assertSee('Overview')
        ->assertSee('Products')
        ->assertSee('Categories')
        ->assertSee('Suppliers')
        ->assertSee('Stock In')
        ->assertSee('Stock Out')
        ->assertSee('Reports')
        ->assertSee('Settings');
});

test('settings destination renders administrator settings cleanly inside dashboard shell', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('settings.index'))
        ->assertOk()
        ->assertSee('Settings')
        ->assertSee('Administrator Profile')
        ->assertSee('Change Password')
        ->assertSee('Workspace Configuration Summary');
});

test('catalog, movement, and reporting modules render cleanly inside dashboard shell', function (string $routeName, string $expectedTitle) {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route($routeName))
        ->assertOk()
        ->assertSee($expectedTitle);
})->with([
    ['products.index', 'Products'],
    ['categories.index', 'Categories'],
    ['suppliers.index', 'Suppliers'],
    ['stock-in.index', 'Stock In'],
    ['stock-out.index', 'Stock Out'],
    ['stock-transactions.index', 'Transaction History'],
    ['reports.index', 'Reports'],
    ['reports.inventory', 'Inventory Report'],
    ['reports.stock-in', 'Stock In Report'],
    ['reports.stock-out', 'Stock Out Report'],
    ['reports.stock-movement', 'Stock Movement Report'],
    ['reports.low-stock', 'Low Stock Report'],
    ['reports.valuation', 'Inventory Valuation Report'],
]);

test('dashboard displays real database-driven category and supplier counts', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Total Categories')
        ->assertSee('Total Suppliers');

    Category::factory()->count(2)->create();
    Supplier::factory()->count(3)->create();

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertViewHas('metrics', fn (array $metrics): bool => $metrics['total_categories'] === 2 && $metrics['total_suppliers'] === 3);
});
