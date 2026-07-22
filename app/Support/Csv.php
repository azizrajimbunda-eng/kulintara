<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Streams report data as CSV.
 *
 * Reports are otherwise only viewable in the browser or as a print layout,
 * neither of which lets an accountant reconcile figures in a spreadsheet or
 * an agency move its data to another system. CSV is a non-proprietary,
 * openly specified format readable without this software.
 */
final class Csv
{
    /**
     * @param  list<string>  $headers
     * @param  iterable<array<int, string|int|float|null>>  $rows
     */
    public static function download(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows): void {
            $handle = fopen('php://output', 'w');

            // Excel assumes the system's legacy encoding unless a UTF-8 byte
            // order mark says otherwise, which mangles peso signs and any
            // non-ASCII payee name.
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, $headers, ',', '"', '');

            foreach ($rows as $row) {
                fputcsv($handle, $row, ',', '"', '');
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
