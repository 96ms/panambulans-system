<?php

declare(strict_types=1);

namespace App\Features\Reports;

use App\Shared\Config\AppConfig;
use App\Shared\Http\Response;
use RuntimeException;

// skidded from arpeggio panel :))
final readonly class CsvExporter
{
    public function __construct(private AppConfig $config) {}

    public function export(string $filename, array $headers, array $rows): Response
    {
        $handle = fopen('php://temp', 'r+');
        if ($handle === false) {
            throw new RuntimeException('Cannot allocate temporary stream for CSV.');
        }

        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, $headers, $this->config->csvDelimiter, $this->config->csvEnclosure, '\\');
        foreach ($rows as $row) {
            $safeRow = array_map($this->sanitizeCell(...), $row);
            fputcsv($handle, $safeRow, $this->config->csvDelimiter, $this->config->csvEnclosure, '\\');
        }

        rewind($handle);
        $content = stream_get_contents($handle);
        fclose($handle);

        return Response::download(
            is_string($content) ? $content : '',
            'text/csv; charset=UTF-8',
            $filename
        );
    }

    private function sanitizeCell(mixed $cell): string
    {
        $str = is_scalar($cell) ? (string) $cell : '';
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $str;
        }

        return $str;
    }
}
