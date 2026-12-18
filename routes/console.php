<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('stockify:check-consistency --json')
    ->dailyAt('02:00')
    ->timezone('Asia/Kolkata')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/consistency-audit.log'))
    ->onFailure(function (): void {
        Log::error('Scheduled Stockify consistency audit failed or detected integrity issues.', [
            'command' => 'stockify:check-consistency --json',
            'log_file' => storage_path('logs/consistency-audit.log'),
        ]);
    });

Schedule::command('stockify:prune-valuation-exports')
    ->dailyAt('03:00')
    ->timezone('Asia/Kolkata')
    ->withoutOverlapping()
    ->onFailure(function (): void {
        Log::error('Scheduled Stockify valuation PDF export pruning failed.', [
            'command' => 'stockify:prune-valuation-exports',
        ]);
    });

Schedule::command('stockify:low-stock-report --fail-on-alerts --json')
    ->dailyAt('08:00')
    ->timezone('Asia/Kolkata')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/low-stock-report.log'))
    ->onFailure(function (): void {
        Log::warning('Scheduled Stockify low-stock monitoring detected alerting inventory or failed.', [
            'command' => 'stockify:low-stock-report --fail-on-alerts --json',
            'log_file' => storage_path('logs/low-stock-report.log'),
        ]);
    });

Schedule::command('horizon:snapshot')
    ->everyFiveMinutes()
    ->withoutOverlapping();
