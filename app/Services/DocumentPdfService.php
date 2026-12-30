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
        $this->ensureFontDir();
        $view->with('forPdf', true);

        return Pdf::loadHTML($this->injectDefaultFont($view->render()))
            ->setPaper('a4', $orientation)
            ->setOption([
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => true,
                'defaultFont' => 'Bookman Old Style',
            ])
            ->download($this->safeFilename($filename));
    }

    public function stream(View $view, string $filename, string $orientation = 'portrait'): Response
    {
        $this->ensureFontDir();
        $view->with('forPdf', true);

        return Pdf::loadHTML($this->injectDefaultFont($view->render()))
            ->setPaper('a4', $orientation)
            ->setOption([
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => true,
                'defaultFont' => 'Bookman Old Style',
            ])
            ->stream($this->safeFilename($filename));
    }

    protected function ensureFontDir(): void
    {
        $dir = storage_path('fonts');
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
    }

    /**
     * Pastikan semua PDF memakai Bookman Old Style sebagai font default
     * selama file font tersedia di public/assets/fonts/bookman.
     */
    protected function injectDefaultFont(string $html): string
    {
        if (str_contains($html, "font-family: 'Bookman Old Style'") || str_contains($html, 'font-family:"Bookman Old Style"')) {
            return $html;
        }

        $regular = public_path('assets/fonts/bookman/BOOKOS.TTF');
        if (! is_file($regular)) {
            return $html;
        }

        $bold = public_path('assets/fonts/bookman/BOOKOSB.TTF');
        $italic = public_path('assets/fonts/bookman/BOOKOSI.TTF');
        $boldItalic = public_path('assets/fonts/bookman/BOOKOSBI.TTF');

        $rules = "@font-face{font-family:'Bookman Old Style';src:url('file://".str_replace('\\', '/', $regular)."') format('truetype');font-weight:normal;font-style:normal;}";
        if (is_file($bold)) {
            $rules .= "@font-face{font-family:'Bookman Old Style';src:url('file://".str_replace('\\', '/', $bold)."') format('truetype');font-weight:bold;font-style:normal;}";
        }
        if (is_file($italic)) {
            $rules .= "@font-face{font-family:'Bookman Old Style';src:url('file://".str_replace('\\', '/', $italic)."') format('truetype');font-weight:normal;font-style:italic;}";
        }
        if (is_file($boldItalic)) {
            $rules .= "@font-face{font-family:'Bookman Old Style';src:url('file://".str_replace('\\', '/', $boldItalic)."') format('truetype');font-weight:bold;font-style:italic;}";
        }

        $style = "<style>{$rules} body, table, th, td, p, div, span, li { font-family: 'Bookman Old Style', 'DejaVu Serif', serif; }</style>";

        return str_contains($html, '</head>')
            ? str_replace('</head>', $style.'</head>', $html)
            : $style.$html;
    }

    protected function safeFilename(string $name): string
    {
        $name = trim($name);
        $name = preg_replace('/\.pdf$/i', '', $name) ?? $name;

        return ($name !== '' ? $name : 'dokumen').'.pdf';
    }
}
