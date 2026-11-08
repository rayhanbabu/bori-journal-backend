<?php

namespace App\Services\PdfService;

use App\Models\Balance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GenerateInstitutionAccountReportPDFService extends PdfServiceBase
{
    public function handle(Request $request, string $schoolUsername)
    {
        $school = $this->resolveSchool($schoolUsername);

        if ($request->filled('YearlyReport') && $request->YearlyReport == 1) {
            return $this->generateYearlyReport($request, $schoolUsername, $school);
        }

        if ($request->filled('MonthlyReport') && $request->MonthlyReport == 1) {
            return $this->generateMonthlyReport($request, $schoolUsername, $school);
        }

        return $this->generateDateRangeReport($request, $schoolUsername, $school);
    }

    private function generateYearlyReport(Request $request, string $schoolUsername, $school)
    {
        $query = Balance::query();
        $query->where('school_username', $schoolUsername);
        $query->where('status', 1);
        $query->where('year', $request->year);
        $query->where('category_type', $request->category_type);

        $query->select(
            'balances.month',
            DB::raw('COUNT(balances.id) as total_number'),
            DB::raw('SUM(balances.amount) as amount'),
        )
            ->groupBy('balances.month');

        $sortField = $request->get('sortField', 'month');
        $sortDirection = $request->get('sortDirection', 'asc');
        $query->orderBy($sortField, $sortDirection);

        $result = $query->get();

        $data = [
            'school' => $school,
            'year' => $request->year,
            'month' => $request->month,
            'MonthlyReport' => null,
            'YearlyReport' => $request->YearlyReport,
            'category_type' => $request->category_type ?? null,
            'result' => $result,
            'date' => date('m/d/Y'),
        ];

        return $this->streamPdf('pdf.institution_report_by_month', $data, 'institution_report_by_month.pdf', 'a4', 'portrait');
    }

    private function generateMonthlyReport(Request $request, string $schoolUsername, $school)
    {
        $query = Balance::query();
        $query->where('school_username', $schoolUsername);
        $query->where('status', 1);
        $query->where('year', $request->year);
        $query->where('month', $request->month);
        $query->where('category_type', $request->category_type);

        $query->select(
            'balances.day',
            DB::raw('COUNT(balances.id) as total_number'),
            DB::raw('SUM(balances.amount) as amount'),
        )
            ->groupBy('balances.day');

        $sortField = $request->get('sortField', 'day');
        $sortDirection = $request->get('sortDirection', 'asc');
        $query->orderBy($sortField, $sortDirection);

        $result = $query->get();

        $data = [
            'school' => $school,
            'year' => $request->year,
            'month' => $request->month,
            'MonthlyReport' => $request->MonthlyReport,
            'YearlyReport' => null,
            'category_type' => $request->category_type ?? null,
            'result' => $result,
            'date' => date('m/d/Y'),
        ];

        return $this->streamPdf('pdf.institution_report_by_month', $data, 'institution_report_by_month.pdf', 'a4', 'portrait');
    }

    private function generateDateRangeReport(Request $request, string $schoolUsername, $school)
    {
        $query = Balance::query();
        $query->with(['category:id,category_name', 'creator:id,name,username', 'updater:id,name,username', 'verified:id,name,username']);
        $query->where('school_username', $schoolUsername);
        $query->where('status', 1);

        if ($request->filled('category_type')) {
            $query->where('category_type', $request->category_type);
        }

        if ($request->filled('date_range') && $request->date_range == 1) {
            $startDate = date('Y-m-d', strtotime($request->start_date));
            $endDate = date('Y-m-d', strtotime($request->end_date));
            $query->whereBetween('date', [$startDate, $endDate]);
        }

        if ($request->filled('dateReport') && $request->dateReport == 1) {
            $query->where('date', $request->date);
        }

        $sortField = $request->get('sortField', 'verified_at');
        $sortDirection = $request->get('sortDirection', 'asc');
        $query->orderBy($sortField, $sortDirection);

        $result = $query->get();

        $data = [
            'start_date' => $request->start_date ?? null,
            'end_date' => $request->end_date ?? null,
            'category_type' => $request->category_type ?? null,
            'school' => $school,
            'result' => $result,
            'date' => date('m/d/Y'),
        ];

        if ($result->count() > 250) {
            return response()->json([
                'message' => 'The number of records is too large to generate a PDF. Please refine your search criteria. Maximum 250 Records Allowed',
                'status' => 'error',
                'total_records' => $result->count(),
            ], 400);
        }

        return $this->streamPdf('pdf.institution_report', $data, 'institution_report.pdf', 'a4', 'portrait');
    }
}
