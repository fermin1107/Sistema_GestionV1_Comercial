<?php

declare(strict_types=1);

namespace App\Modules\Cotizador\Services;

use Mpdf\Mpdf;
use Mpdf\Output\Destination;
use RuntimeException;
use Throwable;

/**
 * Servicio canónico de generación de PDFs comerciales para el Cotizador de Mostrador.
 * Implementado 100% en PHP sobre mPDF para operar de forma idéntica en WAMP y DonWeb Linux.
 */
class CotizadorPdfService
{
    private string $tempDir;

    public function __construct(?string $tempDir = null)
    {
        $this->tempDir = $tempDir ?? (dirname(__DIR__, 3) . '/storage/cache/mpdf');
        if (!is_dir($this->tempDir)) {
            @mkdir($this->tempDir, 0777, true);
        }
    }

    /**
     * Genera el flujo binario de un archivo PDF comercial para una cotización dada.
     *
     * @param array<string, mixed> $cotizacion Estructura completa de la cotización y sus ítems
     * @param bool $isPublicView Si se accede desde la vista pública de clientes
     * @return string Contenido binario del archivo PDF
     * @throws RuntimeException Si la generación falla
     */
    public function generarPdf(array $cotizacion, bool $isPublicView = false): string
    {
        try {
            // Renderizar la plantilla optimizada para mPDF
            ob_start();
            $cotizacionData = $cotizacion;
            require dirname(__DIR__) . '/Views/documento_pdf.php';
            $html = ob_get_clean();

            if (empty($html)) {
                throw new RuntimeException("La plantilla del documento comercial produjo una salida vacía.");
            }

            // Inicializar mPDF en formato A4 vertical con márgenes comerciales
            $mpdf = new Mpdf([
                'mode'                 => 'utf-8',
                'format'               => 'A4',
                'orientation'          => 'P',
                'margin_left'          => 12,
                'margin_right'         => 12,
                'margin_top'           => 12,
                'margin_bottom'        => 14,
                'margin_header'        => 0,
                'margin_footer'        => 6,
                'tempDir'              => $this->tempDir,
                'default_font'         => 'dejavusans',
                'autoPageBreak'        => true,
                'shrink_tables_to_fit' => 1,
            ]);

            $numero = (string)($cotizacion['numero'] ?? 'COT');
            $emisor = (string)company('nombre_comercial', 'Murano Proyectos');

            $mpdf->SetTitle("Cotización {$numero} - {$emisor}");
            $mpdf->SetAuthor($emisor);
            $mpdf->SetCreator('MuranoV2 Cotizador Comercial');

            // Pie de página institucional numerado
            $footerHtml = '<table style="width:100%; border-collapse:collapse; border:none; font-family:\'DejaVu Sans\',sans-serif; font-size:7.5pt; color:#64748b;">
                <tr>
                    <td style="text-align:left; border:none; padding:0;">' . htmlspecialchars($emisor, ENT_QUOTES) . ' &bull; ' . htmlspecialchars($numero, ENT_QUOTES) . '</td>
                    <td style="text-align:right; border:none; padding:0;">Página {PAGENO} de {nbpg}</td>
                </tr>
            </table>';
            $mpdf->SetHTMLFooter($footerHtml);

            $mpdf->WriteHTML($html);

            return $mpdf->Output('', Destination::STRING_RETURN);
        } catch (Throwable $e) {
            error_log(sprintf(
                "[%s] ERROR GENERANDO PDF COTIZADOR (ID %s): %s en %s:%d",
                date('Y-m-d H:i:s'),
                $cotizacion['id'] ?? 'desconocido',
                $e->getMessage(),
                $e->getFile(),
                $e->getLine()
            ));

            throw new RuntimeException("No fue posible generar el documento PDF comercial: " . $e->getMessage(), 0, $e);
        }
    }
}

