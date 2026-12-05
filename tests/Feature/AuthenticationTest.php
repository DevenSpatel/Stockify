<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('login page renders with Stockify branding and no public registration route', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Stockify')
        ->assertSee('Administrator Sign In');

    $this->get('/register')->assertNotFound();
});

test('unauthenticated users are redirected to login from protected routes', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
    $this->get(route('products.index'))->assertRedirect(route('login'));
    $this->get(route('categories.index'))->assertRedirect(route('login'));
    $this->get(route('suppliers.index'))->assertRedirect(route('login'));
    $this->get(route('stock-in.index'))->assertRedirect(route('login'));
    $this->get(route('stock-out.index'))->assertRedirect(route('login'));
    $this->get(route('reports.index'))->assertRedirect(route('login'));
    $this->get(route('settings.index'))->assertRedirect(route('login'));
});

test('administrator can authenticate and session is regenerated', function () {
    $admin = User::factory()->admin()->create([
        'email' => 'admin@stockify.local',
        'password' => 'StrongPass!2026',
    ]);

    $this->get(route('login'));
    $initialSessionId = session()->getId();

    $response = $this->post(route('login.store'), [
        'email' => 'admin@stockify.local',
        'password' => 'StrongPass!2026',
        'remember' => '1',
    ]);

    $response->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($admin);
    expect(session()->getId())->not->toBe($initialSessionId);
});

test('administrator cannot sign in with invalid credentials', function () {
    User::factory()->admin()->create([
        'email' => 'admin@stockify.local',
        'password' => 'StrongPass!2026',
    ]);

    $response = $this->from(route('login'))->post(route('login.store'), [
        'email' => 'admin@stockify.local',
        'password' => 'wrong-password',
    ]);

    $response->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('login request validates required email and password fields', function () {
    $this->from(route('login'))
        ->post(route('login.store'), [
            'email' => 'not-an-email',
            'password' => '',
        ])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['email', 'password']);

    $this->assertGuest();
});

test('non-admin user cannot authenticate or access admin routes', function () {
    $user = User::factory()->create([
        'email' => 'staff@stockify.local',
        'password' => 'StrongPass!2026',
        'is_admin' => false,
    ]);

    $this->post(route('login.store'), [
        'email' => 'staff@stockify.local',
        'password' => 'StrongPass!2026',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('login is throttled after five failed attempts', function () {
    User::factory()->admin()->create([
        'email' => 'admin@stockify.local',
        'password' => 'StrongPass!2026',
    ]);

    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->post(route('login.store'), [
            'email' => 'admin@stockify.local',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');
    }

    $response = $this->post(route('login.store'), [
        'email' => 'admin@stockify.local',
        'password' => 'StrongPass!2026',
    ]);

    $response->assertSessionHasErrors('email');
    $this->assertGuest();
});

test('authenticated administrator can log out and session is invalidated', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('dashboard'))->assertOk();
    $oldSessionId = session()->getId();

    $response = $this->post(route('logout'));

    $response->assertRedirect(route('login'));
    $this->assertGuest();
    expect(session()->getId())->not->toBe($oldSessionId);

    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

test('authenticated administrator visiting login page is redirected to dashboard', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('login'))
        ->assertRedirect(route('dashboard'));
});
