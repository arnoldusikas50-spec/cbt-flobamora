<?php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;

/**
 * Unduhan PDF untuk dokumen cetak yang sama dengan pratinjau cetak browser.
 *
 * View `documents.*` / `guru.tujuan.export_pdf` sudah memakai tabel dan
 * `@page` A4 sehingga langsung kompatibel dengan Dompdf. Flag `forPdf` yang
 * dipasang di sini mematikan `window.print()` dan memasang fallback CSS untuk
 * properti yang tidak didukung Dompdf (`display: grid` / `flex`).
 */
class DocumentPdfService
{
    public function download(View $view, string $filename, string $orientation = 'portrait'): Response
    {
        $view->with('forPdf', true);

        return Pdf::loadHTML($view->render())
            ->setPaper('a4', $orientation)
            ->setOption([
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => true,
            ])
            ->download($this->safeFilename($filename));
    }

    public function stream(View $view, string $filename, string $orientation = 'portrait'): Response
    {
        $view->with('forPdf', true);

        return Pdf::loadHTML($view->render())
            ->setPaper('a4', $orientation)
            ->setOption([
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => true,
            ])
            ->stream($this->safeFilename($filename));
    }

    protected function safeFilename(string $name): string
    {
        $name = trim($name);
        $name = preg_replace('/\.pdf$/i', '', $name) ?? $name;

        return ($name !== '' ? $name : 'dokumen').'.pdf';
    }
}
