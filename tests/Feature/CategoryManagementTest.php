<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('unauthenticated users cannot access category management routes', function () {
    $category = Category::factory()->create();

    $this->get(route('categories.index'))->assertRedirect(route('login'));
    $this->get(route('categories.create'))->assertRedirect(route('login'));
    $this->post(route('categories.store'), ['name' => 'Hardware'])->assertRedirect(route('login'));
    $this->get(route('categories.show', $category))->assertRedirect(route('login'));
    $this->get(route('categories.edit', $category))->assertRedirect(route('login'));
    $this->put(route('categories.update', $category), ['name' => 'Updated'])->assertRedirect(route('login'));
    $this->delete(route('categories.destroy', $category))->assertRedirect(route('login'));
});

test('non-admin users cannot access category management routes', function () {
    $user = User::factory()->create(['is_admin' => false]);

    $this->actingAs($user)
        ->get(route('categories.index'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('administrator can view categories index and detail pages', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create([
        'name' => 'Electrical Supplies',
        'slug' => 'electrical-supplies',
        'description' => 'Conduits, breakers, and industrial wiring.',
    ]);

    $this->actingAs($admin)
        ->get(route('categories.index'))
        ->assertOk()
        ->assertSee('Categories')
        ->assertSee('Electrical Supplies')
        ->assertSee('electrical-supplies');

    $this->actingAs($admin)
        ->get(route('categories.show', $category))
        ->assertOk()
        ->assertSee('Electrical Supplies')
        ->assertSee('Conduits, breakers, and industrial wiring.');
});

test('administrator can create a category and unique slug is generated automatically', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('categories.create'))
        ->assertOk()
        ->assertSee('Add Category');

    $response = $this->actingAs($admin)->post(route('categories.store'), [
        'name' => 'Power Tools',
        'description' => 'Cordless drills, saws, and workshop machinery.',
    ]);

    $response->assertRedirect(route('categories.index'))
        ->assertSessionHas('status');

    $category = Category::query()->where('name', 'Power Tools')->first();

    expect($category)->not->toBeNull()
        ->and($category->slug)->toBe('power-tools')
        ->and($category->description)->toBe('Cordless drills, saws, and workshop machinery.');
});

test('category creation handles slug collisions when punctuation differs', function () {
    $admin = User::factory()->admin()->create();
    Category::factory()->create(['name' => 'Audio & Video', 'slug' => 'audio-video']);

    $this->actingAs($admin)->post(route('categories.store'), [
        'name' => 'Audio Video',
    ])->assertRedirect(route('categories.index'));

    $second = Category::query()->where('name', 'Audio Video')->first();

    expect($second)->not->toBeNull()
        ->and($second->slug)->toBe('audio-video-2');
});

test('administrator can update an existing category', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create([
        'name' => 'Old Name',
        'slug' => 'old-name',
        'description' => 'Initial description.',
    ]);

    $this->actingAs($admin)
        ->get(route('categories.edit', $category))
        ->assertOk()
        ->assertSee('Edit Category')
        ->assertSee('Old Name');

    $this->actingAs($admin)
        ->put(route('categories.update', $category), [
            'name' => 'Packaging Materials',
            'description' => 'Boxes, tape, and protective wrap.',
        ])
        ->assertRedirect(route('categories.index'))
        ->assertSessionHas('status');

    $category->refresh();

    expect($category->name)->toBe('Packaging Materials')
        ->and($category->slug)->toBe('packaging-materials')
        ->and($category->description)->toBe('Boxes, tape, and protective wrap.');
});

test('administrator can delete an unused category', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create(['name' => 'Obsolete Items']);

    $this->actingAs($admin)
        ->delete(route('categories.destroy', $category))
        ->assertRedirect(route('categories.index'))
        ->assertSessionHas('status');

    expect(Category::query()->find($category->id))->toBeNull();
});

test('administrator cannot delete a category associated with existing products', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create(['name' => 'Safety Gear']);
    Product::factory()->count(2)->create(['category_id' => $category->id]);

    $response = $this->actingAs($admin)
        ->delete(route('categories.destroy', $category));

    $response->assertRedirect(route('categories.index'))
        ->assertSessionHas('error');

    expect(session('error'))->toContain('Safety Gear')
        ->and(session('error'))->toContain('2 existing products')
        ->and(Category::query()->find($category->id))->not->toBeNull();
});

test('category search filters categories by name', function () {
    $admin = User::factory()->admin()->create();
    Category::factory()->create(['name' => 'Fasteners', 'slug' => 'fasteners', 'description' => 'Bolts and screws']);
    Category::factory()->create(['name' => 'Lubricants', 'slug' => 'lubricants', 'description' => 'Industrial oils']);

    $this->actingAs($admin)
        ->get(route('categories.index', ['search' => 'Fasten']))
        ->assertOk()
        ->assertSee('Fasteners')
        ->assertDontSee('Lubricants');
});

test('category listing paginates results and preserves search query', function () {
    $admin = User::factory()->admin()->create();

    foreach (range(1, 15) as $index) {
        $label = sprintf('Alpha Category %02d', $index);
        Category::factory()->create([
            'name' => $label,
            'slug' => 'alpha-category-'.$index,
        ]);
    }

    $this->actingAs($admin)
        ->get(route('categories.index'))
        ->assertOk()
        ->assertSee('Alpha Category 01')
        ->assertSee('Alpha Category 10')
        ->assertDontSee('Alpha Category 11');

    $this->actingAs($admin)
        ->get(route('categories.index', ['page' => 2]))
        ->assertOk()
        ->assertSee('Alpha Category 11')
        ->assertSee('Alpha Category 15')
        ->assertDontSee('Alpha Category 01');
});

test('category forms validate required and unique name rules and render errors clearly', function () {
    $admin = User::factory()->admin()->create();
    $existing = Category::factory()->create(['name' => 'Adhesives', 'slug' => 'adhesives']);

    $this->actingAs($admin)
        ->from(route('categories.create'))
        ->followingRedirects()
        ->post(route('categories.store'), [
            'name' => '',
            'description' => 'Missing name',
        ])
        ->assertOk()
        ->assertSee('The category name is required.');

    $this->actingAs($admin)
        ->from(route('categories.create'))
        ->followingRedirects()
        ->post(route('categories.store'), [
            'name' => 'adhesives',
        ])
        ->assertOk()
        ->assertSee('A category with this name already exists.');

    $other = Category::factory()->create(['name' => 'Bearings', 'slug' => 'bearings']);

    $this->actingAs($admin)
        ->from(route('categories.edit', $other))
        ->followingRedirects()
        ->put(route('categories.update', $other), [
            'name' => $existing->name,
        ])
        ->assertOk()
        ->assertSee('A category with this name already exists.');

    // Updating a category with its own unchanged name succeeds.
    $this->actingAs($admin)
        ->put(route('categories.update', $existing), [
            'name' => 'Adhesives',
            'description' => 'Updated notes',
        ])
        ->assertRedirect(route('categories.index'))
        ->assertSessionHas('status');
});

test('missing category records are handled gracefully with 404 response', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get('/categories/999999')
        ->assertNotFound()
        ->assertSee('The requested record could not be found');

    $this->actingAs($admin)
        ->get('/categories/999999/edit')
        ->assertNotFound();
});
