<?php

use App\Jobs\GenerateValuationPdfExportJob;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Laravel\Horizon\Horizon;

uses(RefreshDatabase::class);

test('guests cannot access horizon dashboard or api endpoints', function () {
    $this->get('/horizon')
        ->assertRedirect(route('login'));

    $this->getJson('/horizon/api/stats')
        ->assertUnauthorized();

    expect(Gate::allows('viewHorizon'))->toBeFalse();

    $guestRequest = Request::create('/horizon', 'GET');
    $guestRequest->setUserResolver(static fn (): ?User => null);

    expect(Horizon::check($guestRequest))->toBeFalse();
});

test('non-admin users cannot access horizon dashboard even in local environment', function () {
    $nonAdmin = User::factory()->create(['is_admin' => false]);

    $originalEnvironment = app()->environment();
    app()->detectEnvironment(static fn (): string => 'local');

    try {
        expect(Gate::forUser($nonAdmin)->allows('viewHorizon'))->toBeFalse();

        $nonAdminRequest = Request::create('/horizon', 'GET');
        $nonAdminRequest->setUserResolver(static fn (): User => $nonAdmin);

        expect(Horizon::check($nonAdminRequest))->toBeFalse();
    } finally {
        app()->detectEnvironment(static fn () => $originalEnvironment);
    }

    $this->actingAs($nonAdmin)
        ->getJson('/horizon/api/stats')
        ->assertForbidden();

    $this->actingAs($nonAdmin)
        ->get('/horizon')
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('authorized administrators can access horizon dashboard and gate across environments', function () {
    $admin = User::factory()->admin()->create();

    foreach (['local', 'production'] as $environment) {
        $originalEnvironment = app()->environment();
        app()->detectEnvironment(static fn (): string => $environment);

        try {
            expect(Gate::forUser($admin)->allows('viewHorizon'))->toBeTrue();

            $adminRequest = Request::create('/horizon', 'GET');
            $adminRequest->setUserResolver(static fn (): User => $admin);

            expect(Horizon::check($adminRequest))->toBeTrue();
        } finally {
            app()->detectEnvironment(static fn () => $originalEnvironment);
        }
    }

    $this->actingAs($admin)
        ->get('/horizon')
        ->assertOk()
        ->assertSee('Horizon');
});

test('horizon and queue configuration define redis defaults, environment worker limits, and database fallback', function () {
    $job = new GenerateValuationPdfExportJob(1);

    expect(config('horizon.path'))->toBe('horizon')
        ->and(config('horizon.use'))->toBe('default')
        ->and(config('horizon.middleware'))->toBe(['web', 'auth', 'admin'])
        ->and(config('horizon.defaults.supervisor-1.connection'))->toBe('redis')
        ->and(config('horizon.defaults.supervisor-1.queue'))->toBe(['default'])
        ->and(config('horizon.defaults.supervisor-1.memory'))->toBe(256)
        ->and(config('horizon.defaults.supervisor-1.tries'))->toBe(3)
        ->and(config('horizon.defaults.supervisor-1.timeout'))->toBe(120)
        ->and(config('horizon.environments.local.supervisor-1.minProcesses'))->toBe(1)
        ->and(config('horizon.environments.local.supervisor-1.maxProcesses'))->toBe(2)
        ->and(config('horizon.environments.production.supervisor-1.minProcesses'))->toBe(1)
        ->and(config('horizon.environments.production.supervisor-1.maxProcesses'))->toBe(5)
        ->and(config('queue.connections.redis.driver'))->toBe('redis')
        ->and(config('queue.connections.redis.queue'))->toBe('default')
        ->and(config('queue.connections.redis.retry_after'))->toBeGreaterThan($job->timeout)
        ->and(config('queue.connections.database.driver'))->toBe('database')
        ->and(config('database.default'))->toBe('mysql');
});
