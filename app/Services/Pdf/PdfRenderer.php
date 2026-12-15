<?php

declare(strict_types=1);

namespace App\Services\Pdf;

use Mpdf\Mpdf;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Server-side PDF (Arabic and English, RTL aware) with mPDF. Used where the
 * app had only window.print(), which does nothing inside the Android app.
 */
class PdfRenderer
{
    public function render(string $view, array $data = []): string
    {
        $rtl = app()->getLocale() === 'ar';
        $tmp = storage_path('app/mpdf-tmp');
        if (! is_dir($tmp)) {
            @mkdir($tmp, 0775, true);
        }

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_top' => 14,
            'margin_bottom' => 14,
            'margin_left' => 14,
            'margin_right' => 14,
            'tempDir' => $tmp,
            'default_font' => 'dejavusans',
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
            'useSubstitutions' => true,
        ]);
        $mpdf->SetDirectionality($rtl ? 'rtl' : 'ltr');
        $mpdf->SetCreator(config('app.name', 'Dlinic'));
        $mpdf->WriteHTML(view($view, $data + ['rtl' => $rtl])->render());

        return $mpdf->Output('', 'S');
    }

    public function download(string $view, array $data, string $fileName): StreamedResponse
    {
        $pdf = $this->render($view, $data);

        return new StreamedResponse(function () use ($pdf) {
            echo $pdf;
        }, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.addcslashes($fileName, '"\\').'"',
            'Content-Length' => (string) strlen($pdf),
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
