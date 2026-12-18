<?php

namespace App\Jobs;

use App\Models\ValuationExport;
use App\Services\ReportExportService;
use App\ValuationExportStatus;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class GenerateValuationPdfExportJob implements ShouldQueue
{
    use Queueable;

    /**
     * Maximum attempts before marking the export as failed.
     */
    public int $tries = 3;

    /**
     * Maximum unhandled exceptions before failing permanently.
     */
    public int $maxExceptions = 3;

    /**
     * Maximum seconds the PDF generation job may run.
     */
    public int $timeout = 120;

    /**
     * Ensure worker timeouts trigger failed() cleanup and status update.
     */
    public bool $failOnTimeout = true;

    /**
     * Create a new job instance for the given valuation export record ID.
     */
    public function __construct(
        public readonly int $valuationExportId,
    ) {
        $this->afterCommit();
    }

    /**
     * Calculate progressive retry delays in seconds.
     *
     * @return list<int>
     */
    public function backoff(): array
    {
        return [10, 30, 60];
    }

    /**
     * Generate the Inventory Valuation PDF and persist export completion state.
     */
    public function handle(ReportExportService $exportService): void
    {
        $export = ValuationExport::query()->find($this->valuationExportId);

        if (! $export instanceof ValuationExport || $export->isCompleted()) {
            return;
        }

        $attempt = $this->job !== null ? $this->attempts() : ((int) $export->attempts + 1);

        $export->forceFill([
            'status' => ValuationExportStatus::Processing,
            'attempts' => $attempt,
            'started_at' => $export->started_at ?? now(),
            'error_message' => null,
            'failed_at' => null,
        ])->save();

        try {
            $stored = $exportService->storeValuationPdf(
                filters: $export->filters ?? [],
                uuid: (string) $export->uuid,
                disk: 'local',
            );

            $export->forceFill([
                'status' => ValuationExportStatus::Completed,
                'disk' => $stored['disk'],
                'file_path' => $stored['path'],
                'file_name' => $stored['filename'],
                'file_size' => $stored['size'],
                'completed_at' => now(),
                'error_message' => null,
                'failed_at' => null,
            ])->save();
        } catch (Throwable $exception) {
            if ($this->job === null) {
                $this->failed($exception);
            } elseif ($attempt < $this->tries) {
                $export->forceFill([
                    'status' => ValuationExportStatus::Pending,
                    'error_message' => Str::limit($exception->getMessage(), 500),
                ])->save();
            }

            throw $exception;
        }
    }

    /**
     * Handle terminal job failure after exhausting retries or hitting a timeout.
     */
    public function failed(?Throwable $exception): void
    {
        $export = ValuationExport::query()->find($this->valuationExportId);

        if (! $export instanceof ValuationExport || $export->isCompleted()) {
            return;
        }

        if ($export->file_path !== null) {
            $disk = $export->disk ?? 'local';
            if (Storage::disk($disk)->exists($export->file_path)) {
                Storage::disk($disk)->delete($export->file_path);
            }
        }

        $message = $exception !== null && trim($exception->getMessage()) !== ''
            ? $exception->getMessage()
            : 'Valuation PDF generation failed.';

        $export->forceFill([
            'status' => ValuationExportStatus::Failed,
            'disk' => null,
            'file_path' => null,
            'file_name' => null,
            'file_size' => null,
            'error_message' => Str::limit($message, 500),
            'failed_at' => now(),
        ])->save();
    }
}
