<?php

namespace App\Services\PdfService;

class GeneratePDFService extends PdfServiceBase
{
    public function handle()
    {
        $data = [
            'title' => 'Laravel 10 DOMPDF Example',
            'date' => date('m/d/Y'),
        ];

        return $this->streamPdf('pdf.myPDF', $data, 'marksheet.pdf', 'a4', 'portrait');
    }
}