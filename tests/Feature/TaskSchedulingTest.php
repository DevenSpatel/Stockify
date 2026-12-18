<?php

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Log;

test('scheduler registers daily tasks in Asia/Kolkata timezone and leaves stockify:admin unscheduled', function () {
    $events = collect(app(Schedule::class)->events());

    $findEvent = static fn (string $needle): ?Event => $events->first(
        static fn (Event $event): bool => is_string($event->command) && str_contains($event->command, $needle)
    );

    $consistencyEvent = $findEvent('stockify:check-consistency --json');
    $cleanupEvent = $findEvent('stockify:prune-valuation-exports');
    $lowStockEvent = $findEvent('stockify:low-stock-report --fail-on-alerts --json');
    $horizonSnapshotEvent = $findEvent('horizon:snapshot');
    $adminEvent = $findEvent('stockify:admin');

    expect($events)->toHaveCount(4)
        ->and($adminEvent)->toBeNull();

    expect($consistencyEvent)->toBeInstanceOf(Event::class)
        ->and($consistencyEvent->expression)->toBe('0 2 * * *')
        ->and($consistencyEvent->timezone)->toBe('Asia/Kolkata')
        ->and($consistencyEvent->withoutOverlapping)->toBeTrue()
        ->and($consistencyEvent->shouldAppendOutput)->toBeTrue()
        ->and($consistencyEvent->output)->toBe(storage_path('logs/consistency-audit.log'));

    expect($cleanupEvent)->toBeInstanceOf(Event::class)
        ->and($cleanupEvent->expression)->toBe('0 3 * * *')
        ->and($cleanupEvent->timezone)->toBe('Asia/Kolkata')
        ->and($cleanupEvent->withoutOverlapping)->toBeTrue();

    expect($lowStockEvent)->toBeInstanceOf(Event::class)
        ->and($lowStockEvent->expression)->toBe('0 8 * * *')
        ->and($lowStockEvent->timezone)->toBe('Asia/Kolkata')
        ->and($lowStockEvent->withoutOverlapping)->toBeTrue()
        ->and($lowStockEvent->shouldAppendOutput)->toBeTrue()
        ->and($lowStockEvent->output)->toBe(storage_path('logs/low-stock-report.log'));

    expect($horizonSnapshotEvent)->toBeInstanceOf(Event::class)
        ->and($horizonSnapshotEvent->expression)->toBe('*/5 * * * *')
        ->and($horizonSnapshotEvent->withoutOverlapping)->toBeTrue();

    $this->artisan('schedule:list')
        ->expectsOutputToContain('stockify:check-consistency --json')
        ->expectsOutputToContain('stockify:prune-valuation-exports')
        ->expectsOutputToContain('stockify:low-stock-report --fail-on-alerts --json')
        ->expectsOutputToContain('horizon:snapshot')
        ->doesntExpectOutputToContain('stockify:admin')
        ->assertExitCode(0);
});

test('scheduled task failure hooks log failures appropriately', function () {
    $events = collect(app(Schedule::class)->events());

    $findEvent = static fn (string $needle): Event => $events->firstOrFail(
        static fn (Event $event): bool => is_string($event->command) && str_contains($event->command, $needle)
    );

    Log::spy();

    $consistencyEvent = clone $findEvent('stockify:check-consistency --json');
    $consistencyEvent->exitCode = 1;
    $consistencyEvent->callAfterCallbacks(app());

    $cleanupEvent = clone $findEvent('stockify:prune-valuation-exports');
    $cleanupEvent->exitCode = 1;
    $cleanupEvent->callAfterCallbacks(app());

    $lowStockEvent = clone $findEvent('stockify:low-stock-report --fail-on-alerts --json');
    $lowStockEvent->exitCode = 1;
    $lowStockEvent->callAfterCallbacks(app());

    Log::shouldHaveReceived('error')->twice();
    Log::shouldHaveReceived('warning')->once();
});
