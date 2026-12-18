<?php

use App\Models\User;
use App\Models\ValuationExport;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('prune-valuation-exports deletes completed and failed exports older than 14 days along with private PDFs', function () {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-18 03:00:00', 'Asia/Kolkata'));
    Storage::fake('local');

    try {
        $admin = User::factory()->admin()->create();

        $expiredCompleted = ValuationExport::factory()->completed()->create([
            'user_id' => $admin->id,
            'completed_at' => now()->subDays(14)->subMinute(),
        ]);
        Storage::disk('local')->put($expiredCompleted->file_path, '%PDF-1.4 expired');

        $retainedCompleted = ValuationExport::factory()->completed()->create([
            'user_id' => $admin->id,
            'completed_at' => now()->subDays(13)->subHours(23),
        ]);
        Storage::disk('local')->put($retainedCompleted->file_path, '%PDF-1.4 retained');

        $expiredFailed = ValuationExport::factory()->failed()->create([
            'user_id' => $admin->id,
            'failed_at' => now()->subDays(15),
        ]);

        $retainedFailed = ValuationExport::factory()->failed()->create([
            'user_id' => $admin->id,
            'failed_at' => now()->subDays(10),
        ]);

        $this->artisan('stockify:prune-valuation-exports')
            ->expectsOutputToContain('Pruned 2 valuation export record(s) and deleted 1 PDF file(s).')
            ->assertExitCode(Command::SUCCESS);

        $this->assertDatabaseMissing('valuation_exports', ['id' => $expiredCompleted->id]);
        $this->assertDatabaseMissing('valuation_exports', ['id' => $expiredFailed->id]);
        $this->assertDatabaseHas('valuation_exports', ['id' => $retainedCompleted->id]);
        $this->assertDatabaseHas('valuation_exports', ['id' => $retainedFailed->id]);

        Storage::disk('local')->assertMissing($expiredCompleted->file_path);
        Storage::disk('local')->assertExists($retainedCompleted->file_path);
    } finally {
        CarbonImmutable::setTestNow();
    }
});

test('prune-valuation-exports cleans up stale pending and processing records older than 24 hours', function () {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-18 03:00:00', 'Asia/Kolkata'));
    Storage::fake('local');

    try {
        $admin = User::factory()->admin()->create();

        $stalePending = ValuationExport::factory()->create([
            'user_id' => $admin->id,
            'created_at' => now()->subHours(25),
        ]);

        $recentPending = ValuationExport::factory()->create([
            'user_id' => $admin->id,
            'created_at' => now()->subHours(23),
        ]);

        $staleProcessing = ValuationExport::factory()->processing()->create([
            'user_id' => $admin->id,
            'started_at' => now()->subHours(25),
            'disk' => 'local',
            'file_path' => 'exports/valuation/stale-processing.pdf',
        ]);
        Storage::disk('local')->put($staleProcessing->file_path, '%PDF-1.4 partial');

        $recentProcessing = ValuationExport::factory()->processing()->create([
            'user_id' => $admin->id,
            'started_at' => now()->subHours(12),
        ]);

        $this->artisan('stockify:prune-valuation-exports')
            ->expectsOutputToContain('Pruned 2 valuation export record(s) and deleted 1 PDF file(s).')
            ->assertExitCode(Command::SUCCESS);

        $this->assertDatabaseMissing('valuation_exports', ['id' => $stalePending->id]);
        $this->assertDatabaseMissing('valuation_exports', ['id' => $staleProcessing->id]);
        $this->assertDatabaseHas('valuation_exports', ['id' => $recentPending->id]);
        $this->assertDatabaseHas('valuation_exports', ['id' => $recentProcessing->id]);

        Storage::disk('local')->assertMissing($staleProcessing->file_path);
    } finally {
        CarbonImmutable::setTestNow();
    }
});

test('prune-valuation-exports safely deletes expired records when PDF files are already missing', function () {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-18 03:00:00', 'Asia/Kolkata'));
    Storage::fake('local');

    try {
        $admin = User::factory()->admin()->create();

        $missingFileExport = ValuationExport::factory()->completed()->create([
            'user_id' => $admin->id,
            'completed_at' => now()->subDays(20),
        ]);

        $this->artisan('stockify:prune-valuation-exports')
            ->expectsOutputToContain('Pruned 1 valuation export record(s) and deleted 0 PDF file(s).')
            ->expectsOutputToContain('Skipped 1 missing PDF file(s) already absent from storage.')
            ->assertExitCode(Command::SUCCESS);

        $this->assertDatabaseMissing('valuation_exports', ['id' => $missingFileExport->id]);
    } finally {
        CarbonImmutable::setTestNow();
    }
});

test('prune-valuation-exports retains records when file deletion returns false', function () {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-18 03:00:00', 'Asia/Kolkata'));
    Log::spy();

    try {
        $admin = User::factory()->admin()->create();

        $healthyExport = ValuationExport::factory()->completed()->create([
            'user_id' => $admin->id,
            'disk' => 'local',
            'completed_at' => now()->subDays(20),
        ]);

        $failingExport = ValuationExport::factory()->completed()->create([
            'user_id' => $admin->id,
            'disk' => 'failing-disk',
            'completed_at' => now()->subDays(20),
        ]);

        $healthyDisk = Mockery::mock(Filesystem::class);
        $healthyDisk->shouldReceive('exists')->once()->with($healthyExport->file_path)->andReturn(true);
        $healthyDisk->shouldReceive('delete')->once()->with($healthyExport->file_path)->andReturn(true);

        $failingDisk = Mockery::mock(Filesystem::class);
        $failingDisk->shouldReceive('exists')->once()->with($failingExport->file_path)->andReturn(true);
        $failingDisk->shouldReceive('delete')->once()->with($failingExport->file_path)->andReturn(false);

        Storage::shouldReceive('disk')->with('local')->andReturn($healthyDisk);
        Storage::shouldReceive('disk')->with('failing-disk')->andReturn($failingDisk);

        $this->artisan('stockify:prune-valuation-exports')
            ->expectsOutputToContain('Pruned 1 valuation export record(s) and deleted 1 PDF file(s).')
            ->expectsOutputToContain('Retained 1 valuation export record(s) because their PDF files could not be safely deleted.')
            ->assertExitCode(Command::FAILURE);

        $this->assertDatabaseMissing('valuation_exports', ['id' => $healthyExport->id]);
        $this->assertDatabaseHas('valuation_exports', ['id' => $failingExport->id]);

        Log::shouldHaveReceived('error')->once();
    } finally {
        CarbonImmutable::setTestNow();
    }
});

test('prune-valuation-exports retains records when filesystem throws an exception', function () {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-18 03:00:00', 'Asia/Kolkata'));
    Log::spy();

    try {
        $admin = User::factory()->admin()->create();

        $export = ValuationExport::factory()->completed()->create([
            'user_id' => $admin->id,
            'disk' => 'local',
            'completed_at' => now()->subDays(20),
        ]);

        $throwingDisk = Mockery::mock(Filesystem::class);
        $throwingDisk->shouldReceive('exists')->once()->with($export->file_path)->andReturn(true);
        $throwingDisk->shouldReceive('delete')->once()->with($export->file_path)->andThrow(new RuntimeException('Permission denied'));

        Storage::shouldReceive('disk')->with('local')->andReturn($throwingDisk);

        $this->artisan('stockify:prune-valuation-exports')
            ->expectsOutputToContain('Pruned 0 valuation export record(s) and deleted 0 PDF file(s).')
            ->expectsOutputToContain('Retained 1 valuation export record(s) because their PDF files could not be safely deleted.')
            ->assertExitCode(Command::FAILURE);

        $this->assertDatabaseHas('valuation_exports', ['id' => $export->id]);

        Log::shouldHaveReceived('error')->once();
    } finally {
        CarbonImmutable::setTestNow();
    }
});
