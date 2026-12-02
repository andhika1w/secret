<?php

declare(strict_types=1);

namespace App\Services;

use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Helper ekspor CSV UTF-8 (dengan BOM untuk Excel) beserta metadata laporan.
 */
class CsvExporter
{
    /**
     * @param  list<array{0: string, 1: string}>  $metadata
     * @param  list<string>  $headers
     * @param  iterable<int, list<string|int|float|null>>  $rows
     */
    public function download(string $filename, array $metadata, array $headers, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(
            function () use ($metadata, $headers, $rows): void {
                $handle = fopen('php://output', 'wb');

                if ($handle === false) {
                    return;
                }

                // UTF-8 BOM agar Excel di Windows membaca karakter khusus dengan benar
                fwrite($handle, "\xEF\xBB\xBF");

                foreach ($metadata as $metaRow) {
                    fputcsv($handle, [
                        $this->sanitize($metaRow[0] ?? ''),
                        $this->sanitize($metaRow[1] ?? ''),
                    ]);
                }

                if ($metadata !== []) {
                    fputcsv($handle, []);
                }

                fputcsv($handle, array_map($this->sanitize(...), $headers));

                foreach ($rows as $row) {
                    fputcsv($handle, array_map($this->sanitize(...), $row));
                }

                fclose($handle);
            },
            $filename,
            [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ],
        );
    }

    private function sanitize(string|int|float|null $value): string
    {
        $text = (string) ($value ?? '');

        if ($text !== '' && preg_match('/^[=+\-@\t\r]/', $text) === 1) {
            return "'".$text;
        }

        return $text;
    }
}
