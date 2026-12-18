<?php

namespace App\Console\Commands;

use App\Models\ValuationExport;
use App\ValuationExportStatus;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

#[Signature('stockify:prune-valuation-exports')]
#[Description('Prune expired valuation PDF export records and their private storage artifacts')]
class PruneValuationExportsCommand extends Command
{
    /**
     * Retention window in days for completed and failed exports.
     */
    private const TERMINAL_RETENTION_DAYS = 14;

    /**
     * Retention window in hours for stale pending or processing exports.
     */
    private const STALE_INFLIGHT_HOURS = 24;

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $now = CarbonImmutable::now();
        $terminalCutoff = $now->subDays(self::TERMINAL_RETENTION_DAYS);
        $staleCutoff = $now->subHours(self::STALE_INFLIGHT_HOURS);

        $deletedRecords = 0;
        $deletedFiles = 0;
        $missingFiles = 0;
        $failedRecords = 0;

        $expiredExports = $this->expiredExportsQuery($terminalCutoff, $staleCutoff)
            ->lazyById();

        foreach ($expiredExports as $export) {
            $fileOutcome = $this->deleteAssociatedFile($export);

            if ($fileOutcome === 'failed') {
                $failedRecords++;

                continue;
            }

            if ($fileOutcome === 'deleted') {
                $deletedFiles++;
            } elseif ($fileOutcome === 'missing') {
                $missingFiles++;
            }

            $export->delete();
            $deletedRecords++;
        }

        $this->components->info("Pruned {$deletedRecords} valuation export record(s) and deleted {$deletedFiles} PDF file(s).");

        if ($missingFiles > 0) {
            $this->line("Skipped {$missingFiles} missing PDF file(s) already absent from storage.");
        }

        if ($failedRecords > 0) {
            $this->components->error("Retained {$failedRecords} valuation export record(s) because their PDF files could not be safely deleted.");

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /**
     * Build the query for terminal exports older than 14 days and stale in-flight exports older than 24 hours.
     *
     * @return Builder<ValuationExport>
     */
    private function expiredExportsQuery(CarbonImmutable $terminalCutoff, CarbonImmutable $staleCutoff): Builder
    {
        return ValuationExport::query()->where(function (Builder $query) use ($terminalCutoff, $staleCutoff): void {
            $query->where(function (Builder $completedQuery) use ($terminalCutoff): void {
                $completedQuery->where('status', ValuationExportStatus::Completed)
                    ->where(function (Builder $dateQuery) use ($terminalCutoff): void {
                        $dateQuery->where('completed_at', '<', $terminalCutoff)
                            ->orWhere(function (Builder $fallbackQuery) use ($terminalCutoff): void {
                                $fallbackQuery->whereNull('completed_at')
                                    ->where('created_at', '<', $terminalCutoff);
                            });
                    });
            })->orWhere(function (Builder $failedQuery) use ($terminalCutoff): void {
                $failedQuery->where('status', ValuationExportStatus::Failed)
                    ->where(function (Builder $dateQuery) use ($terminalCutoff): void {
                        $dateQuery->where('failed_at', '<', $terminalCutoff)
                            ->orWhere(function (Builder $fallbackQuery) use ($terminalCutoff): void {
                                $fallbackQuery->whereNull('failed_at')
                                    ->where('created_at', '<', $terminalCutoff);
                            });
                    });
            })->orWhere(function (Builder $pendingQuery) use ($staleCutoff): void {
                $pendingQuery->where('status', ValuationExportStatus::Pending)
                    ->where('created_at', '<', $staleCutoff);
            })->orWhere(function (Builder $processingQuery) use ($staleCutoff): void {
                $processingQuery->where('status', ValuationExportStatus::Processing)
                    ->where(function (Builder $dateQuery) use ($staleCutoff): void {
                        $dateQuery->where('started_at', '<', $staleCutoff)
                            ->orWhere(function (Builder $fallbackQuery) use ($staleCutoff): void {
                                $fallbackQuery->whereNull('started_at')
                                    ->where('created_at', '<', $staleCutoff);
                            });
                    });
            });
        });
    }

    /**
     * Safely delete the stored private PDF artifact for the given export record.
     *
     * @return 'deleted'|'missing'|'none'|'failed'
     */
    private function deleteAssociatedFile(ValuationExport $export): string
    {
        $filePath = $export->file_path;

        if (! is_string($filePath) || trim($filePath) === '') {
            return 'none';
        }

        $diskName = is_string($export->disk) && trim($export->disk) !== ''
            ? trim($export->disk)
            : 'local';

        try {
            $disk = Storage::disk($diskName);

            if (! $disk->exists($filePath)) {
                return 'missing';
            }

            if (! $disk->delete($filePath)) {
                Log::error('Failed to delete expired valuation export PDF file.', [
                    'valuation_export_id' => $export->id,
                    'uuid' => $export->uuid,
                    'disk' => $diskName,
                    'file_path' => $filePath,
                ]);

                $this->error("Could not delete PDF file [{$filePath}] on disk [{$diskName}] for export {$export->uuid}.");

                return 'failed';
            }

            return 'deleted';
        } catch (Throwable $exception) {
            Log::error('Filesystem error while pruning expired valuation export PDF file.', [
                'valuation_export_id' => $export->id,
                'uuid' => $export->uuid,
                'disk' => $diskName,
                'file_path' => $filePath,
                'exception' => $exception->getMessage(),
            ]);

            $this->error("Filesystem error for export {$export->uuid}: {$exception->getMessage()}");

            return 'failed';
        }
    }
}
