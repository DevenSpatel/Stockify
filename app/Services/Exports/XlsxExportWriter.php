<?php

namespace App\Services\Exports;

use Illuminate\Database\Query\Builder as BaseQueryBuilder;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\NumericCell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class XlsxExportWriter
{
    /**
     * Stream rows into an OpenSpout XLSX workbook and download with automatic cleanup.
     *
     * @param  list<string>  $headings
     * @param  callable(object): list<array{type: 'string'|'int'|'currency', value: string|int|float}>  $rowMapper
     */
    public function download(
        string $filename,
        string $sheetTitle,
        array $headings,
        BaseQueryBuilder $query,
        callable $rowMapper,
    ): BinaryFileResponse {
        $baseTempPath = tempnam(sys_get_temp_dir(), 'stockify_export_');
        $xlsxPath = $baseTempPath !== false
            ? $baseTempPath.'.xlsx'
            : storage_path('app/'.uniqid('stockify_export_', true).'.xlsx');

        if ($baseTempPath !== false && file_exists($baseTempPath)) {
            @unlink($baseTempPath);
        }

        $writer = new Writer;

        try {
            $writer->openToFile($xlsxPath);
            $writer->getCurrentSheet()->setName(substr($sheetTitle, 0, 31));

            $headerStyle = new Style(
                fontBold: true,
                backgroundColor: 'EAECE9',
            );
            $currencyStyle = new Style(format: '[$₹-4009]#,##,##0.00');
            $integerStyle = new Style(format: '#,##0');

            $headerCells = array_map(
                fn (string $heading): Cell => new StringCell($heading, $headerStyle),
                $headings
            );
            $writer->addRow(new Row($headerCells));

            foreach ($query->cursor() as $record) {
                $mapped = $rowMapper($record);
                $cells = [];

                foreach ($mapped as $cell) {
                    $cells[] = match ($cell['type']) {
                        'int' => new NumericCell((int) $cell['value'], $integerStyle),
                        'currency' => new NumericCell((float) $cell['value'], $currencyStyle),
                        default => new StringCell($this->sanitizeSpreadsheetText((string) $cell['value'])),
                    };
                }

                $writer->addRow(new Row($cells));
            }

            $writer->close();
        } catch (Throwable $exception) {
            if (file_exists($xlsxPath)) {
                @unlink($xlsxPath);
            }

            throw $exception;
        }

        return response()->download($xlsxPath, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'X-Content-Type-Options' => 'nosniff',
        ])->deleteFileAfterSend(true);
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
