<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('unauthenticated and non-admin users cannot access or mutate settings', function () {
    $this->get(route('settings.index'))->assertRedirect(route('login'));
    $this->put(route('settings.profile.update'), ['name' => 'Test'])->assertRedirect(route('login'));
    $this->put(route('settings.password.update'), ['password' => 'Secret123!'])->assertRedirect(route('login'));

    $nonAdmin = User::factory()->create(['is_admin' => false]);

    $this->actingAs($nonAdmin)
        ->get(route('settings.index'))
        ->assertRedirect(route('login'));
    $this->assertGuest();

    $this->actingAs($nonAdmin)
        ->put(route('settings.profile.update'), ['name' => 'Test', 'email' => 'test@example.com'])
        ->assertRedirect(route('login'));
    $this->assertGuest();
});

test('settings page renders non-sensitive system configuration and hides secrets', function () {
    $admin = User::factory()->admin()->create([
        'name' => 'Primary Admin',
        'email' => 'admin@stockify.local',
    ]);

    $response = $this->actingAs($admin)->get(route('settings.index'));

    $response->assertOk()
        ->assertSee('Primary Admin')
        ->assertSee('admin@stockify.local')
        ->assertSee('Workspace Configuration Summary')
        ->assertSee('php artisan stockify:admin')
        ->assertDontSee((string) config('app.key'));
});

test('administrator can update profile details with normalized email validation', function () {
    $admin = User::factory()->admin()->create([
        'name' => 'Old Admin',
        'email' => 'old@stockify.local',
    ]);

    $this->actingAs($admin)
        ->put(route('settings.profile.update'), [
            'name' => 'Updated Admin',
            'email' => '  NEW.Admin@Stockify.Local ',
        ])
        ->assertRedirect(route('settings.index'))
        ->assertSessionHas('status');

    $admin->refresh();

    expect($admin->name)->toBe('Updated Admin')
        ->and($admin->email)->toBe('new.admin@stockify.local');

    $this->actingAs($admin)
        ->from(route('settings.index'))
        ->put(route('settings.profile.update'), [
            'name' => '',
            'email' => 'invalid-email',
        ])
        ->assertRedirect(route('settings.index'))
        ->assertSessionHasErrors(['name', 'email']);
});

test('administrator can rotate password only when current password is verified', function () {
    $admin = User::factory()->admin()->create([
        'email' => 'admin@stockify.local',
        'password' => 'CurrentPass!2026',
    ]);

    // Wrong current password rejected
    $this->actingAs($admin)
        ->from(route('settings.index'))
        ->put(route('settings.password.update'), [
            'current_password' => 'WrongPass!2026',
            'password' => 'NewStrongPass!2026',
            'password_confirmation' => 'NewStrongPass!2026',
        ])
        ->assertRedirect(route('settings.index'))
        ->assertSessionHasErrorsIn('passwordUpdate', 'current_password');

    expect(Hash::check('CurrentPass!2026', $admin->refresh()->password))->toBeTrue();

    // Valid password rotation succeeds
    $this->actingAs($admin)
        ->put(route('settings.password.update'), [
            'current_password' => 'CurrentPass!2026',
            'password' => 'NewStrongPass!2026',
            'password_confirmation' => 'NewStrongPass!2026',
        ])
        ->assertRedirect(route('settings.index'))
        ->assertSessionHas('status');

    expect(Hash::check('NewStrongPass!2026', $admin->refresh()->password))->toBeTrue();
});
