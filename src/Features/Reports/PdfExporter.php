<?php

declare(strict_types=1);

namespace App\Features\Reports;

use App\Shared\Config\AppConfig;
use App\Shared\Http\ExportLimitExceededException;
use App\Shared\Http\Response;
use App\Shared\Http\TemplateRenderer;
use Dompdf\Dompdf;
use Dompdf\Options;

final readonly class PdfExporter
{
    public function __construct(
        private AppConfig $config,
        private TemplateRenderer $renderer,
    ) {}

    public function export(string $filename, string $title, string $subtitle, array $headers, array $rows, string $disclaimer): Response
    {
        if (count($rows) > $this->config->exportMaxPdfRows) {
            throw new ExportLimitExceededException(sprintf(
                'Eksport PDF przekracza limit %d wierszy. Zawęź filtry lub pobierz plik CSV.',
                $this->config->exportMaxPdfRows
            ));
        }

        $html = $this->renderer->renderPartial('reports/pdf_document', [
            'title' => $title,
            'subtitle' => $subtitle,
            'headers' => $headers,
            'rows' => $rows,
            'disclaimer' => $disclaimer,
        ]);

        $options = new Options();
        $options->set('defaultFont', $this->config->pdfFont);
        $options->set('isRemoteEnabled', false);
        $options->set('isPhpEnabled', false);
        $options->set('chroot', $this->config->rootPath);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper($this->config->pdfPaper, $this->config->pdfOrientation);
        $dompdf->render();

        return Response::download((string) $dompdf->output(), 'application/pdf', $filename);
    }
}
