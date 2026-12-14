<?php

declare(strict_types=1);

namespace App\Features\Reports;

use App\Features\AdminAmbulances\AmbulanceRepository;
use App\Features\AdminUsers\AdminUserRepository;
use App\Features\CleaningLogs\DurationCalculator;
use App\Features\Products\ProductRepository;
use App\Shared\Auth\AuthenticatedUser;
use App\Shared\Config\AppConfig;
use App\Shared\Http\ErrorRenderer;
use App\Shared\Http\ExportLimitExceededException;
use App\Shared\Http\Request;
use App\Shared\Http\Response;
use App\Shared\Http\TemplateRenderer;
use App\Shared\Value\Quantity;
use DateTimeImmutable;

final readonly class ReportController
{
    public function __construct(
        private AppConfig $config,
        private ReportRepository $reports,
        private AmbulanceRepository $ambulances,
        private ProductRepository $products,
        private AdminUserRepository $users,
        private CsvExporter $csv,
        private PdfExporter $pdf,
        private TemplateRenderer $renderer,
        private ErrorRenderer $errorRenderer,
    ) {}

    public function index(Request $request, AuthenticatedUser $user): Response
    {
        return Response::html($this->renderer->render('reports/index', [], currentUser: $user, pageTitle: 'Raporty i zestawienia'));
    }

    public function monthly(Request $request, AuthenticatedUser $user): Response
    {
        $now = new DateTimeImmutable('now');
        $year = max($this->config->reportMinYear, min($this->config->reportMaxYear, $request->queryInt('year', (int) $now->format('Y'))));
        $month = max(1, min(12, $request->queryInt('month', (int) $now->format('m'))));
        $rows = $this->reports->monthlyIssues($year, $month);
        $format = $request->queryString('export');

        if ($format === 'csv' || $format === 'pdf') {
            $exportRows = array_map(
                static fn(array $r): array => [
                    (string) $r['product_name'],
                    (string) $r['category_name'],
                    Quantity::fromDatabaseValue((string) $r['total_issued'])->toDisplayString(),
                    (string) $r['unit_symbol'],
                ],
                $rows
            );
            return $this->exportSafely(
                $format,
                sprintf('raport_miesieczny_wydan_%04d_%02d', $year, $month),
                sprintf('Raport miesięczny wydań do ambulansów (%02d/%04d)', $month, $year),
                'Zestawienie ogólne produktów wydanych do ambulansów',
                ['Produkt', 'Kategoria', 'Wydano do ambulansu', 'Jednostka'],
                $exportRows,
                $this->config->issueReportDisclaimer,
                $user,
            );
        }

        return Response::html(
            $this->renderer->render(
                'reports/monthly',
                ['year' => $year, 'month' => $month, 'minYear' => $this->config->reportMinYear, 'maxYear' => $this->config->reportMaxYear, 'rows' => $rows],
                currentUser: $user,
                pageTitle: 'Raport miesięczny wydań',
            )
        );
    }

    public function ambulances(Request $request, AuthenticatedUser $user): Response
    {
        [$dateFrom, $dateTo] = $this->dateRange($request);
        $selectedIds = $request->queryIntList('ambulance_ids');
        $matrix = $this->buildComparisonMatrix($this->reports->ambulanceComparison($dateFrom, $dateTo, $selectedIds));
        $format = $request->queryString('export');

        if ($format === 'csv' || $format === 'pdf') {
            $headers = array_merge(['Produkt', 'Jednostka'], $matrix['ambulances'], ['Razem wydano do ambulansów']);
            $exportRows = [];
            foreach ($matrix['rows'] as $row) {
                $line = [$row['product_name'], $row['unit_symbol']];
                foreach ($matrix['ambulances'] as $ambCode) {
                    $line[] = Quantity::fromMilliUnits($row['by_ambulance'][$ambCode] ?? 0)->toDisplayString();
                }
                $line[] = Quantity::fromMilliUnits($row['total_milli'])->toDisplayString();
                $exportRows[] = $line;
            }

            return $this->exportSafely(
                $format,
                sprintf('porownanie_ambulansow_%s_%s', $dateFrom, $dateTo),
                'Raport wydań do ambulansów i porównanie pojazdów',
                sprintf('Okres: od %s do %s', $dateFrom, $dateTo),
                $headers,
                $exportRows,
                $this->config->issueReportDisclaimer,
                $user,
            );
        }

        return Response::html(
            $this->renderer->render(
                'reports/ambulances',
                ['dateFrom' => $dateFrom, 'dateTo' => $dateTo, 'selectedIds' => $selectedIds, 'allAmbulances' => $this->ambulances->findAll(), 'matrix' => $matrix],
                currentUser: $user,
                pageTitle: 'Raport ambulansów',
            )
        );
    }

    public function issues(Request $request, AuthenticatedUser $user): Response
    {
        [$dateFrom, $dateTo] = $this->dateRange($request);
        $productId = $request->queryInt('product_id', 0);
        $ambulanceId = $request->queryInt('ambulance_id', 0);
        $userId = $request->queryInt('user_id', 0);
        $format = $request->queryString('export');

        if ($format === 'csv' || $format === 'pdf') {
            $limit = $format === 'csv' ? $this->config->exportMaxCsvRows : $this->config->exportMaxPdfRows;
            $rows = $this->reports->detailedIssuesForExport($dateFrom, $dateTo, $productId, $ambulanceId, $userId, $limit);
            $exportRows = array_map(
                static fn(array $r): array => [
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

            return $this->exportSafely(
                $format,
                sprintf('szczegolowe_wydania_%s_%s', $dateFrom, $dateTo),
                'Szczegółowy wykaz wydań do ambulansów',
                sprintf('Okres: od %s do %s', $dateFrom, $dateTo),
                ['ID', 'Data i godzina', 'Ambulans', 'Produkt', 'Wydano do ambulansu', 'Jednostka', 'Pracownik'],
                $exportRows,
                $this->config->issueReportDisclaimer,
                $user,
            );
        }

        $page = max(1, $request->queryInt('page', 1));
        $perPage = $this->config->paginationPerPage;
        $list = $this->reports->detailedIssuesPaginated($dateFrom, $dateTo, $productId, $ambulanceId, $userId, $page, $perPage);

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
                    'rows' => $list['items'],
                    'page' => $page,
                    'totalPages' => max(1, (int) ceil($list['total'] / $perPage)),
                ],
                currentUser: $user,
                pageTitle: 'Szczegółowy raport wydań',
            )
        );
    }

    public function cleaning(Request $request, AuthenticatedUser $user): Response
    {
        [$dateFrom, $dateTo] = $this->dateRange($request);
        $ambulanceId = $request->queryInt('ambulance_id', 0);
        $userId = $request->queryInt('user_id', 0);
        $summary = $this->reports->cleaningSummary($dateFrom, $dateTo, $ambulanceId, $userId);
        $format = $request->queryString('export');

        if ($format === 'csv' || $format === 'pdf') {
            $exportRows = array_map(
                static fn(array $r): array => [
                    (string) $r['user_name'],
                    (string) $r['ambulance_code'],
                    (string) $r['cleaning_count'],
                    DurationCalculator::formatMinutes((int) $r['total_minutes']),
                    (string) $r['total_minutes'],
                ],
                $summary
            );

            return $this->exportSafely(
                $format,
                sprintf('raport_sprzatan_%s_%s', $dateFrom, $dateTo),
                'Raport kart sprzątania i ewidencji czasu pracy',
                sprintf('Okres: od %s do %s', $dateFrom, $dateTo),
                ['Pracownik', 'Ambulans', 'Liczba sprzątań', 'Łączny czas', 'Łącznie (minuty)'],
                $exportRows,
                $this->config->cleaningReportDisclaimer,
                $user,
            );
        }

        $page = max(1, $request->queryInt('page', 1));
        $perPage = $this->config->paginationPerPage;
        $details = $this->reports->cleaningDetailsPaginated($dateFrom, $dateTo, $ambulanceId, $userId, $page, $perPage);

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
                    'details' => $details['items'],
                    'page' => $page,
                    'totalPages' => max(1, (int) ceil($details['total'] / $perPage)),
                ],
                currentUser: $user,
                pageTitle: 'Raport kart sprzątania',
            )
        );
    }

    private function exportSafely(
        string $format,
        string $fileBase,
        string $title,
        string $subtitle,
        array $headers,
        array $exportRows,
        string $disclaimer,
        AuthenticatedUser $user,
    ): Response {
        try {
            return $format === 'csv'
                ? $this->csv->export($fileBase . '.csv', $headers, $exportRows)
                : $this->pdf->export($fileBase . '.pdf', $title, $subtitle, $headers, $exportRows, $disclaimer);
        } catch (ExportLimitExceededException $exception) {
            return $this->errorRenderer->render(422, $exception->getMessage(), $user);
        }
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

    private function buildComparisonMatrix(array $rawRows): array
    {
        $ambulanceCodes = [];
        $products = [];

        foreach ($rawRows as $row) {
            $ambCode = (string) $row['ambulance_code'];
            $prodId = (int) $row['product_id'];
            $milli = Quantity::fromDatabaseValue((string) $row['total_issued'])->milliUnits();

            $ambulanceCodes[$ambCode] = $ambCode;
            $products[$prodId] ??= [
                'product_name' => (string) $row['product_name'],
                'unit_symbol' => (string) $row['unit_symbol'],
                'by_ambulance' => [],
                'total_milli' => 0,
            ];
            $products[$prodId]['by_ambulance'][$ambCode] = ($products[$prodId]['by_ambulance'][$ambCode] ?? 0) + $milli;
            $products[$prodId]['total_milli'] += $milli;
        }

        ksort($ambulanceCodes, SORT_NATURAL);
        return ['ambulances' => array_values($ambulanceCodes), 'rows' => array_values($products)];
    }
}