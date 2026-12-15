<?php

namespace App\Services\Exports;

use App\Support\Currency;
use Illuminate\Database\Query\Builder as BaseQueryBuilder;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CsvExportWriter
{
    /**
     * Stream rows directly to the HTTP response as UTF-8 CSV with BOM and formula protection.
     *
     * @param  list<string>  $headings
     * @param  callable(object): list<array{type: 'string'|'int'|'currency', value: string|int|float}>  $rowMapper
     */
    public function stream(
        string $filename,
        array $headings,
        BaseQueryBuilder $query,
        callable $rowMapper,
    ): StreamedResponse {
        return response()->streamDownload(function () use ($headings, $query, $rowMapper): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $headings);

            foreach ($query->cursor() as $record) {
                $cells = $rowMapper($record);
                $csvRow = [];

                foreach ($cells as $cell) {
                    $csvRow[] = match ($cell['type']) {
                        'int' => (string) (int) $cell['value'],
                        'currency' => Currency::format($cell['value']),
                        default => $this->sanitizeSpreadsheetText((string) $cell['value']),
                    };
                }

                fputcsv($handle, $csvRow);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Neutralize spreadsheet formula injection characters in exported string values.
     */
    private function sanitizeSpreadsheetText(string $value): string
    {
        if ($value === '') {
            return '';
        }

        if (in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
