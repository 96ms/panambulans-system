<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Features\Reports\CsvExporter;
use App\Shared\Http\ExportLimitExceededException;
use PHPUnit\Framework\TestCase;
use Tests\TestConfigFactory;

final class CsvExporterTest extends TestCase
{
    public function testNeutralizesFormulaInjectionAndPrependsUtf8Bom(): void
    {
        $config = TestConfigFactory::create();
        $exporter = new CsvExporter($config);

        $response = $exporter->export('test.csv', ['Produkt', 'Ilość'], [
            ['=CMD|calc', '10'],
            ['+SUM(A1)', '5'],
        ]);

        self::assertSame(200, $response->statusCode);
        self::assertStringStartsWith("\xEF\xBB\xBF", $response->body);
        self::assertStringContainsString("'=CMD|calc", $response->body);
        self::assertStringContainsString("'+SUM(A1)", $response->body);
    }

    public function testThrowsWhenRowLimitIsExceeded(): void
    {
        $config = TestConfigFactory::create([
            'export' => ['max_csv_rows' => 100],
        ]);
        $exporter = new CsvExporter($config);
        $rows = array_fill(0, 101, ['Produkt', '1']);

        $this->expectException(ExportLimitExceededException::class);
        $exporter->export('too_many.csv', ['A', 'B'], $rows);
    }
}
