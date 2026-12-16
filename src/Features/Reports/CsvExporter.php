<?php

declare(strict_types=1);

namespace App\Features\Reports;

use App\Shared\Config\AppConfig;
use App\Shared\Http\ExportLimitExceededException;
use App\Shared\Http\Response;
use App\Shared\Value\Cast;
use RuntimeException;

final readonly class CsvExporter
{
    public function __construct(private AppConfig $config) {}

    public function export(string $filename, array $headers, array $rows): Response
    {
        if (count($rows) > $this->config->exportMaxCsvRows) {
            throw new ExportLimitExceededException(sprintf(
                'Eksport CSV przekracza limit %d wierszy. Zawęź zakres filtrów.',
                $this->config->exportMaxCsvRows
            ));
        }

        $handle = fopen('php://temp', 'r+');
        if ($handle === false) {
            throw new RuntimeException('Cannot allocate temporary stream for CSV.');
        }

        $safeHeaders = array_map($this->sanitizeCell(...), $headers);
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, $safeHeaders, $this->config->csvDelimiter, $this->config->csvEnclosure, '\\');
        foreach ($rows as $row) {
            $safeRow = array_map($this->sanitizeCell(...), is_array($row) ? $row : []);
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
        $str = Cast::string($cell);
        if ($str === '') {
            return '';
        }

        if (in_array($str[0], ['=', '+', '-', '@', "\t", "\r", "\n"], true)) {
            return "'" . $str;
        }

        $trimmedLeft = ltrim($str, " \t\r\n");
        if ($trimmedLeft !== '' && in_array($trimmedLeft[0], ['=', '+', '-', '@'], true)) {
            return "'" . $str;
        }

        return $str;
    }
}
