<?php

declare(strict_types=1);

namespace App\Features\Reports;

use App\Features\AdminAmbulances\AmbulanceRepository;
use App\Features\AdminUsers\AdminUserRepository;
use App\Features\CleaningLogs\DurationCalculator;
use App\Features\Products\ProductRepository;
use App\Shared\Auth\AuthenticatedUser;
use App\Shared\Config\AppConfig;
use App\Shared\Http\Request;
use App\Shared\Http\Response;
use App\Shared\Http\TemplateRenderer;
use App\Shared\Value\Quantity;
use DateTimeImmutable;

final readonly class ReportController {
    public function __construct(
        private AppConfig $config,
        private ReportRepository $reports,
        private AmbulanceRepository $ambulances,
        private ProductRepository $products,
        private AdminUserRepository $users,
        private CsvExporter $csv,
        private PdfExporter $pdf,
        private TemplateRenderer $renderer,
    ) {

    }

    public function index(Request $request, AuthenticatedUser $user): Response {
        return Response::html(
            $this->renderer->render(
                'reports/index',
                [],
                currentUser: $user,
                pageTitle: 'Raporty i zestawienia',
            )
        );
    }

    public function monthly(Request $request, AuthenticatedUser $user): Response {
        $now = new DateTimeImmutable('now');
        $year = max($this->config->reportMinYear, min($this->config->reportMaxYear, $request->queryInt('year', (int) $now->format('Y'))));
        $month = max(1, min(12, $request->queryInt('month', (int) $now->format('m'))));
        $rows = $this->reports->monthlyIssues($year, $month);
        $format = $request->queryString('export');

        if ($format === 'csv' || $format === 'pdf') {
            $headers = ['Produkt', 'Kategoria', 'Wydano do ambulansu', 'Jednostka'];
            $exportRows = array_map(
                static fn (array $r): array => [
                    (string) $r['product_name'],
                    (string) $r['category_name'],
                    Quantity::fromDatabaseValue((string) $r['total_issued'])->toDisplayString(),
                    (string) $r['unit_symbol'],
                ],
                $rows
            );
            $fileBase = sprintf('raport_miesieczny_wydan_%04d_%02d', $year, $month);

            return $format === 'csv'
                ? $this->csv->export($fileBase . '.csv', $headers, $exportRows)
                : $this->pdf->export(
                    $fileBase . '.pdf',
                    sprintf('Raport miesieczny wydań do ambulansow (%02d/%04d)', $month, $year),
                    'Zestawienie ogolne produktow wydanych do ambulansów',
                    $headers,
                    $exportRows,
                    $this->config->issueReportDisclaimer
                );
        }

        return Response::html(
            $this->renderer->render(
                'reports/monthly',
                [
                    'year' => $year,
                    'month' => $month,
                    'minYear' => $this->config->reportMinYear,
                    'maxYear' => $this->config->reportMaxYear,
                    'rows' => $rows,
                ],
                currentUser: $user,
                pageTitle: 'Raport miesieczny wydań',
            )
        );
    }

    public function ambulances(Request $request, AuthenticatedUser $user): Response {
        [$dateFrom, $dateTo] = $this->dateRange($request);
        $selectedIds = $request->queryIntList('ambulance_ids');
        $rawRows = $this->reports->ambulanceComparison($dateFrom, $dateTo, $selectedIds);

        $matrix = $this->buildComparisonMatrix($rawRows);
        $format = $request->queryString('export');

        if ($format === 'csv' || $format === 'pdf') {
            $headers = array_merge(['Produkt', 'Jednostka'], $matrix['ambulances'], ['Razem wydano do ambulansow']);
            $exportRows = [];
            foreach ($matrix['rows'] as $row) {
                $line = [$row['product_name'], $row['unit_symbol']];
                foreach ($matrix['ambulances'] as $ambCode) {
                    $milli = $row['by_ambulance'][$ambCode] ?? 0;
                    $line[] = Quantity::fromMilliUnits($milli)->toDisplayString();
                }
                $line[] = Quantity::fromMilliUnits($row['total_milli'])->toDisplayString();
                $exportRows[] = $line;
            }
            $fileBase = sprintf('porownanie_ambulansow_%s_%s', $dateFrom, $dateTo);

            return $format === 'csv'
                ? $this->csv->export($fileBase . '.csv', $headers, $exportRows)
                : $this->pdf->export(
                    $fileBase . '.pdf',
                    'Raport wydań do ambulansow i porownanie pojazdów',
                    sprintf('Okres: od %s do %s', $dateFrom, $dateTo),
                    $headers,
                    $exportRows,
                    $this->config->issueReportDisclaimer
                );
        }

        return Response::html(
            $this->renderer->render(
                'reports/ambulances',
                [
                    'dateFrom' => $dateFrom,
                    'dateTo' => $dateTo,
                    'selectedIds' => $selectedIds,
                    'allAmbulances' => $this->ambulances->findAll(),
                    'matrix' => $matrix,
                ],
                currentUser: $user,
                pageTitle: 'Raport ambulansów',
            )
        );
    }

    public function issues(Request $request, AuthenticatedUser $user): Response {
        [$dateFrom, $dateTo] = $this->dateRange($request);
        $productId = $request->queryInt('product_id', 0);
        $ambulanceId = $request->queryInt('ambulance_id', 0);
        $userId = $request->queryInt('user_id', 0);
        $rows = $this->reports->detailedIssues($dateFrom, $dateTo, $productId, $ambulanceId, $userId);
        $format = $request->queryString('export');

        if ($format === 'csv' || $format === 'pdf') {
            $headers = ['ID', 'Data i godzina', 'Ambulans', 'Produkt', 'Wydano do ambulansu', 'Jednostka', 'Pracownik'];
            $exportRows = array_map(
                static fn (array $r): array => [
                    '#' . (int) $r['id'],
                    (string) $r['issued_at'],
                    (string) $r['ambulance_code'],
                    (string) $r['product_name'],
                    Quantity::fromDatabaseValue((string) $r['quantity'])->toDisplayString(),
                    (string) $r['unit_symbol'],
                    (string) $r['user_name'],
                ],
                $rows
            );
            $fileBase = sprintf('szczegolowe_wydania_%s_%s', $dateFrom, $dateTo);

            return $format === 'csv'
                ? $this->csv->export($fileBase . '.csv', $headers, $exportRows)
                : $this->pdf->export(
                    $fileBase . '.pdf',
                    'Szczegółowy wykaz wydan do ambulansów',
                    sprintf('Okres: od %s do %s', $dateFrom, $dateTo),
                    $headers,
                    $exportRows,
                    $this->config->issueReportDisclaimer
                );
        }

        return Response::html(
            $this->renderer->render(
                'reports/issues',
                [
                    'dateFrom' => $dateFrom,
                    'dateTo' => $dateTo,
                    'productId' => $productId,
                    'ambulanceId' => $ambulanceId,
                    'userId' => $userId,
                    'products' => $this->products->findAllForFilter(),
                    'ambulances' => $this->ambulances->findAll(),
                    'users' => $this->users->findAll(),
                    'rows' => $rows,
                ],
                currentUser: $user,
                pageTitle: 'Szczegolowy raport wydań',
            )
        );
    }

    public function cleaning(Request $request, AuthenticatedUser $user): Response {
        [$dateFrom, $dateTo] = $this->dateRange($request);
        $ambulanceId = $request->queryInt('ambulance_id', 0);
        $userId = $request->queryInt('user_id', 0);
        $summary = $this->reports->cleaningSummary($dateFrom, $dateTo, $ambulanceId, $userId);
        $details = $this->reports->cleaningDetails($dateFrom, $dateTo, $ambulanceId, $userId);
        $format = $request->queryString('export');

        if ($format === 'csv' || $format === 'pdf') {
            $headers = ['Pracownik', 'Ambulans', 'Liczba sprzątań', 'Łączny czas', 'Łącznie (minuty)'];
            $exportRows = array_map(
                static fn (array $r): array => [
                    (string) $r['user_name'],
                    (string) $r['ambulance_code'],
                    (string) $r['cleaning_count'],
                    DurationCalculator::formatMinutes((int) $r['total_minutes']),
                    (string) $r['total_minutes'],
                ],
                $summary
            );
            $fileBase = sprintf('raport_sprzatan_%s_%s', $dateFrom, $dateTo);

            return $format === 'csv'
                ? $this->csv->export($fileBase . '.csv', $headers, $exportRows)
                : $this->pdf->export(
                    $fileBase . '.pdf',
                    'Raport kart sprzątania i ewidencji czasu pracy',
                    sprintf('Okres: od %s do %s', $dateFrom, $dateTo),
                    $headers,
                    $exportRows,
                    $this->config->cleaningReportDisclaimer
                );
        }

        return Response::html(
            $this->renderer->render(
                'reports/cleaning',
                [
                    'dateFrom' => $dateFrom,
                    'dateTo' => $dateTo,
                    'ambulanceId' => $ambulanceId,
                    'userId' => $userId,
                    'ambulances' => $this->ambulances->findAll(),
                    'users' => $this->users->findAll(),
                    'summary' => $summary,
                    'details' => $details,
                ],
                currentUser: $user,
                pageTitle: 'Raport kart sprzątania',
            )
        );
    }

    private function dateRange(Request $request): array
    {
        $now = new DateTimeImmutable('now');
        $defaultFrom = $now->modify('first day of this month')->format('Y-m-d');
        $defaultTo = $now->format('Y-m-d');

        $from = $this->parseDateOrDefault($request->queryString('date_from'), $defaultFrom);
        $to = $this->parseDateOrDefault($request->queryString('date_to'), $defaultTo);

        if ($from > $to) {
            $from = $to;
        }

        return [$from, $to];
    }

    private function parseDateOrDefault(string $raw, string $default): string
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw) !== 1) {
            return $default;
        }

        $parsed = DateTimeImmutable::createFromFormat('Y-m-d', $raw);
        return ($parsed !== false && $parsed->format('Y-m-d') === $raw) ? $raw : $default;
    }

    private function buildComparisonMatrix(array $rawRows): array {
        $ambulanceCodes = [];
        $products = [];

        foreach ($rawRows as $row) {
            $ambCode = (string) $row['ambulance_code'];
            $prodId = (int) $row['product_id'];
            $milli = Quantity::fromDatabaseValue((string) $row['total_issued'])->milliUnits();

            $ambulanceCodes[$ambCode] = $ambCode;
            if (!isset($products[$prodId])) {
                $products[$prodId] = [
                    'product_name' => (string) $row['product_name'],
                    'unit_symbol' => (string) $row['unit_symbol'],
                    'by_ambulance' => [],
                    'total_milli' => 0,
                ];
            }
            $products[$prodId]['by_ambulance'][$ambCode] = ($products[$prodId]['by_ambulance'][$ambCode] ?? 0) + $milli;
            $products[$prodId]['total_milli'] += $milli;
        }

        ksort($ambulanceCodes, SORT_NATURAL);

        return [
            'ambulances' => array_values($ambulanceCodes),
            'rows' => array_values($products),
        ];
    }
}