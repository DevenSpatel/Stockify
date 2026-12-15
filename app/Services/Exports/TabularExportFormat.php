<?php

namespace App\Services\Exports;

use Illuminate\Http\Request;

enum TabularExportFormat: string
{
    case Csv = 'csv';
    case Xlsx = 'xlsx';

    /**
     * Resolve and validate the requested tabular export format from the HTTP request.
     */
    public static function fromRequest(Request $request, self $default = self::Csv): self
    {
        $raw = strtolower(trim((string) $request->query('format', $default->value)));
        $format = self::tryFrom($raw);

        abort_if($format === null, 404);

        return $format;
    }

    /**
     * Resolve a string or enum format value to a supported tabular format.
     */
    public static function resolve(self|string $format): self
    {
        if ($format instanceof self) {
            return $format;
        }

        return strtolower(trim($format)) === self::Xlsx->value
            ? self::Xlsx
            : self::Csv;
    }
}
