<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\PdfService\GeneratePaymentReportByGroupPDFService;
use App\Services\PdfService\GenerateInstitutionAccountReportPDFService;
use App\Services\PdfService\GenerateInvoiceDueReportPDFService;

class PaymentPdfController extends Controller
{
    public function generatePaymentReportByGroupPDF(Request $request, $school_username, GeneratePaymentReportByGroupPDFService $service)
    {
        return $service->handle($request, $school_username);
    }

    public function generateInstitutionAccountReportPDF(Request $request, $school_username, GenerateInstitutionAccountReportPDFService $service)
    {
        return $service->handle($request, $school_username);
    }

    public function generateInvoiceDueReportPDF(Request $request, $school_username, GenerateInvoiceDueReportPDFService $service)
    {
        return $service->handle($request, $school_username);
    }
}
