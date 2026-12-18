<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\ValuationExport;
use App\ValuationExportStatus;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ValuationExport>
 */
class ValuationExportFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'user_id' => User::factory()->admin(),
            'status' => ValuationExportStatus::Pending,
            'filters' => [],
            'disk' => null,
            'file_path' => null,
            'file_name' => null,
            'file_size' => null,
            'attempts' => 0,
            'error_message' => null,
            'started_at' => null,
            'completed_at' => null,
            'failed_at' => null,
        ];
    }

    /**
     * Indicate that the export is currently processing.
     */
    public function processing(): static
    {
        return $this->state(fn (): array => [
            'status' => ValuationExportStatus::Processing,
            'attempts' => 1,
            'started_at' => now(),
        ]);
    }

    /**
     * Indicate that the export completed with a stored private PDF artifact.
     */
    public function completed(?string $uuid = null): static
    {
        return $this->state(function (array $attributes) use ($uuid): array {
            $resolvedUuid = $uuid ?? (string) ($attributes['uuid'] ?? Str::uuid());

            return [
                'uuid' => $resolvedUuid,
                'status' => ValuationExportStatus::Completed,
                'disk' => 'local',
                'file_path' => 'exports/valuation/'.$resolvedUuid.'.pdf',
                'file_name' => 'stockify-inventory-valuation-'.now()->format('Ymd_His').'.pdf',
                'file_size' => 2048,
                'attempts' => 1,
                'started_at' => now()->subSeconds(2),
                'completed_at' => now(),
                'failed_at' => null,
                'error_message' => null,
            ];
        });
    }

    /**
     * Indicate that the export failed after exhausting retries.
     */
    public function failed(string $message = 'PDF generation timed out.'): static
    {
        return $this->state(fn (): array => [
            'status' => ValuationExportStatus::Failed,
            'attempts' => 3,
            'error_message' => $message,
            'started_at' => now()->subMinutes(2),
            'failed_at' => now(),
        ]);
    }
}
