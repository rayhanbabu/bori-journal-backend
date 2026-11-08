<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\Finalresult;
use App\Models\School;
use App\Models\Mark;
use App\Models\Enroll;
use App\Models\Exam;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use App\Models\Subject;
use Illuminate\Support\Facades\Exception;
use App\Models\Result;
use App\Models\Admitcard;
use App\Models\User;
use App\Models\Attendance;
use App\Models\payrole;
use App\Models\Testimonial;
use App\Services\PdfService\GenerateAdmitCardPDFService;
use App\Services\PdfService\GenerateAdmitCardPDFWithoutSubjectService;
use App\Services\PdfService\GenerateAttendancePDFService;
use App\Services\PdfService\GenerateInputFormPDFService;
use App\Services\PdfService\GenerateMarksheetPDFService;
use App\Services\PdfService\GenerateMarksheetPDFStudentService;
use App\Services\PdfService\GenerateMeritListPDFService;
use App\Services\PdfService\GenerateCombinedMeritListPDFService;
use App\Services\PdfService\GeneratePDFService;
use App\Services\PdfService\GeneratePayrolePDFService;
use App\Services\PdfService\GenerateSeatPlanPDFService;
use App\Services\PdfService\GenerateSubjectMarkPDFService;
use App\Services\PdfService\GenerateSummaryPDFService;
use App\Services\PdfService\GenerateCombinedSummaryPDFService;
use App\Services\PdfService\GenerateTabulationPDFService;
use App\Services\PdfService\GenerateCombinedTabulationPDFService;
use App\Services\PdfService\GenerateTestimonialPDFService;
use App\Services\PdfService\GenerateAdmitCardAPIService;
use App\Services\PdfService\MarksheetAPIService;
use App\Services\PdfService\CombinedMarksheetAPIService;
use App\Services\PdfService\CombinedMarksheetV2APIService;
use App\Services\PdfService\SummaryAPIService;
use App\Services\PdfService\TabulationAPIService;


class PdfController extends Controller
{
  

            public function generatePDF(GeneratePDFService $service)
            {
                return $service->handle();
            }

            public function generateMarksheetPDF_Student(Request $request, $school_username, GenerateMarksheetPDFStudentService $service)
            {
                return $service->handle($request, $school_username);
            }

            public function generateMarksheetPDF(Request $request, $school_username, GenerateMarksheetPDFService $service)
            {
                return $service->handle($request, $school_username);
            }

            public function generateTabulationPDF(Request $request, $school_username, GenerateTabulationPDFService $service)
            {
                return $service->handle($request, $school_username);
            }

            public function generateCombinedTabulationPDF(Request $request, $school_username, GenerateCombinedTabulationPDFService $service)
            {
                return $service->handle($request, $school_username);
            }

            public function generateSummaryPDF(Request $request, $school_username, GenerateSummaryPDFService $service)
            {
                return $service->handle($request, $school_username);
            }

            public function generateCombinedSummaryPDF(Request $request, $school_username, GenerateCombinedSummaryPDFService $service)
            {
                return $service->handle($request, $school_username);
            }

            public function generateInputFormPDF(Request $request, $school_username, GenerateInputFormPDFService $service)
            {
                return $service->handle($request, $school_username);
            }

            public function generateAdmitCardPDF(Request $request, $school_username, GenerateAdmitCardPDFService $service)
            {
                return $service->handle($request, $school_username);
            }

            public function generateSubjectMarkPDF(Request $request, $school_username, GenerateSubjectMarkPDFService $service)
            {
                return $service->handle($request, $school_username);
            }

            public function generateAttendancePDF(Request $request, $school_username, GenerateAttendancePDFService $service)
            {
                return $service->handle($request, $school_username);
            }

            public function generatePayrolePDF(Request $request, $school_username, GeneratePayrolePDFService $service)
            {
                return $service->handle($request, $school_username);
            }

            public function generateMeritListPDF(Request $request, $school_username, GenerateMeritListPDFService $service)
            {
                return $service->handle($request, $school_username);
            }

            public function generateCombinedMeritListPDF(Request $request, $school_username, GenerateCombinedMeritListPDFService $service)
            {
                return $service->handle($request, $school_username);
            }

            public function generateAdmitCardPDFWithoutSubject(Request $request, $school_username, GenerateAdmitCardPDFWithoutSubjectService $service)
            {
                return $service->handle($request, $school_username);
            }

            public function generateSeatPlanPDF(Request $request, $school_username, GenerateSeatPlanPDFService $service)
            {
                return $service->handle($request, $school_username);
            }

            public function generateTestimonialPDF(Request $request, $school_username, $id, GenerateTestimonialPDFService $service)
            {
                return $service->handle($school_username, $id);
            }


            public function AdmitCardAPIService(Request $request, $school_username, GenerateAdmitCardAPIService $service)
            {
                return $service->handle($request, $school_username);
            }

            public function MarksheetAPIService(Request $request, $school_username, MarksheetAPIService $service)
            {
                return $service->handle($request, $school_username);
            }

            public function CombinedMarksheetAPIService(Request $request, $school_username, CombinedMarksheetAPIService $service)
            {
                return $service->handle($request, $school_username);
            }

            public function CombinedMarksheetV2APIService(Request $request, $school_username, CombinedMarksheetV2APIService $service)
            {
                return $service->handle($request, $school_username);
            }

            public function SummaryAPIService(Request $request, $school_username, SummaryAPIService $service)
            {
                return $service->handle($request, $school_username);
            }

            public function TabulationAPIService(Request $request, $school_username, TabulationAPIService $service)
            {
                return $service->handle($request, $school_username);
            }

}


