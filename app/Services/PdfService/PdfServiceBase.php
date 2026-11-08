<?php

namespace App\Services\PdfService;

use App\Models\School;
use Barryvdh\DomPDF\Facade\Pdf;

abstract class PdfServiceBase
{
    protected function resolveSchool(string $schoolUsername): ?School
    {
        return School::with('user:id,profile_picture')
            ->where('school_username', $schoolUsername)
            ->first();
    }

    protected function streamPdf(string $view, array $data, string $file, string $paper = 'a4', string $orientation = 'portrait', bool $showPageNumbers = false)
    {
        ini_set('memory_limit', '1024M');
        set_time_limit(300);

        $pdf = Pdf::loadView($view, $data)
            ->setPaper($paper, $orientation)
            ->setOption([
                'isRemoteEnabled' => true,
                'defaultFont' => 'sans-serif',
            ]);

        if ($showPageNumbers) {
            // Must use end_document — page_script before render runs on empty pages
            $pdf->setCallbacks([
                [
                    'event' => 'end_document',
                    'f' => function (int $pageNumber, int $pageCount, $canvas, $fontMetrics) {
                        $text = 'Page ' . $pageNumber . ' of ' . $pageCount;
                        $font = $fontMetrics->getFont('DejaVu Sans');
                        $size = 10;
                        $width = $fontMetrics->getTextWidth($text, $font, $size);
                        $x = $canvas->get_width() - $width - 28;
                        $y = $canvas->get_height() - 20;
                        $canvas->text($x, $y, $text, $font, $size);
                    },
                ],
            ]);
        }

        return $pdf->stream($file);
    }


}