<?php

namespace App\Http\Controllers;

use App\Services\PdfService\GeneratePDFService;


class PdfController extends Controller
{
            public function generatePDF(GeneratePDFService $service)
            {
                return $service->handle();
            }
}
