<?php

namespace App\Services\PdfService;

use App\Models\Payment;
use App\Models\Sessionyear;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GeneratePaymentReportByGroupPDFService extends PdfServiceBase
{
    public function handle(Request $request, string $schoolUsername)
    {
        $validator = validator($request->all(), [
            'sessionyear_id' => 'required|integer|exists:sessionyears,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $sessionyear = Sessionyear::where('id', $request->sessionyear_id)->first();
        $sessionyear_name = $sessionyear->sessionyear_name;
        $school = $this->resolveSchool($schoolUsername);

        if ($request->filled('date_range') || $request->filled('dateReport') || $request->filled('SingleStudentReport')) {
            return $this->generateGroupReport($request, $schoolUsername, $school);
        }

        if ($request->filled('MonthlyReport') && $request->MonthlyReport == 1) {
            return $this->generateMonthlyReport($request, $schoolUsername, $school, $sessionyear_name);
        }

        if ($request->filled('YearlyReport') && $request->YearlyReport == 1) {
            return $this->generateYearlyReport($request, $schoolUsername, $school, $sessionyear_name);
        }
    }

    private function generateGroupReport(Request $request, string $schoolUsername, $school)
    {
        $query = Payment::query();
        $query->with('invoices.feetype:id,feetype_name');
        $query->with([
            'student',
            'enroll.sessionyear:id,sessionyear_name',
            'enroll.programyear:id,programyear_name',
            'enroll.level:id,level_name',
            'enroll.faculty:id,faculty_name',
            'enroll.department:id,department_name',
            'enroll.section:id,section_name',
        ]);
        $query->with(['creator:id,name,username', 'updater:id,name,username']);
        $query->where('school_username', $schoolUsername);
        $query->where('payment_status', 1);

        $query->whereHas('enroll', function ($q) use ($request) {
            $q->where('sessionyear_id', $request->sessionyear_id);

            $filterFields = [
                'programyear_id',
                'level_id',
                'faculty_id',
                'department_id',
                'section_id',
                'student_id',
            ];

            foreach ($filterFields as $field) {
                if ($request->filled($field)) {
                    $q->where($field, $request->$field);
                }
            }
        });

        if ($request->filled('payment_type')) {
            $query->where('payment_type', $request->payment_type);
        }

        if ($request->filled('created_by')) {
            $query->where('created_by', $request->created_by);
        }

  

        if ($request->filled('date_range') && $request->date_range == 1) {
            $startDate = date('Y-m-d', strtotime($request->start_date));
            $endDate = date('Y-m-d', strtotime($request->end_date));
            $query->whereBetween('date', [$startDate, $endDate]);
        }

        if ($request->filled('dateReport') && $request->dateReport == 1 && $request->filled('date')) {
            $query->where('date', $request->date);
        }

     

        $perPage = max(1, min((int) $request->input('perPage', 350), 350));
        $page = max(1, (int) $request->input('page', 1));
        $paymentPaginator = $query->paginate($perPage, ['*'], 'page', $page);
        $payment = $paymentPaginator->getCollection();

        $creatorName = 'All';
        if ($request->filled('created_by')) {
            $creatorName = User::where('id', $request->created_by)->value('name') ?? 'N/A';
        }

        $data = [
            'start_date' => $request->start_date ?? null,
            'end_date' => $request->end_date ?? null,
            'payment_type' => $request->payment_type ?? null,
            'creator' => $creatorName,
            'date_range' => $request->date_range ?? null,
            'dateReport' => $request->dateReport ?? null,
            'sessionyear_id' => $request->sessionyear_id ?? null,
            'programyear_id' => $request->programyear_id ?? null,
            'level_id' => $request->level_id ?? null,
            'faculty_id' => $request->faculty_id ?? null,
            'department_id' => $request->department_id ?? null,
            'section_id' => $request->section_id ?? null,
            'school' => $school,
            'result' => $payment,
            'date' => $request->date ?? null,
            'current_page' => $paymentPaginator->currentPage(),
            'last_page' => $paymentPaginator->lastPage(),
            'per_page' => $paymentPaginator->perPage(),
            'total_records' => $paymentPaginator->total(),
        ];

        return $this->streamPdf('pdf.payment_report_by_group', $data, 'payment_report_by_group.pdf', 'a4', 'landscape');
    }

    private function generateMonthlyReport(Request $request, string $schoolUsername, $school, string $sessionyear_name)
    {
        $query = Payment::query();
        $query->where('school_username', $schoolUsername);
        $query->where('payment_status', 1);
        $query->where('year', $request->year);
        $query->where('month', $request->month);
        $query->whereHas('enroll', function ($q) use ($request) {
            $q->where('sessionyear_id', $request->sessionyear_id);
        });

        if ($request->filled('payment_type')) {
            $query->where('payment_type', $request->payment_type);
        }

        if ($request->filled('created_by')) {
            $query->where('created_by', $request->created_by);
        }

        $query->select(
            'payments.day',
            DB::raw('COUNT(payments.id) as total_number'),
            DB::raw('SUM(payments.amount) as amount'),
        )
            ->groupBy('payments.day');

        $sortField = $request->get('sortField', 'day');
        $sortDirection = $request->get('sortDirection', 'asc');
        $query->orderBy($sortField, $sortDirection);

        $result = $query->get();

        $creatorName = 'All';
        if ($request->filled('created_by')) {
            $creatorName = User::where('id', $request->created_by)->value('name') ?? 'N/A';
        }

        $data = [
            'school' => $school,
            'month' => $request->month,
            'year' => $request->year,
            'sessionyear_id' => $request->sessionyear_id,
            'sessionyear_name' => $sessionyear_name,
            'MonthlyReport' => $request->MonthlyReport,
            'YearlyReport' => null,
            'payment_type' => $request->payment_type ?? null,
            'creator' => $creatorName,
            'result' => $result,
            'date' => date('m/d/Y'),
        ];

        return $this->streamPdf('pdf.payment_report_by_month', $data, 'payment_report_by_month.pdf', 'a4', 'portrait');
    }

    private function generateYearlyReport(Request $request, string $schoolUsername, $school, string $sessionyear_name)
    {
        $query = Payment::query();
        $query->where('school_username', $schoolUsername);
        $query->where('payment_status', 1);
        $query->where('year', $request->year);
        $query->whereHas('enroll', function ($q) use ($request) {
            $q->where('sessionyear_id', $request->sessionyear_id);
        });

        if ($request->filled('payment_type')) {
            $query->where('payment_type', $request->payment_type);
        }

        if ($request->filled('created_by')) {
            $query->where('created_by', $request->created_by);
        }

        $query->select(
            'payments.month',
            DB::raw('COUNT(payments.id) as total_number'),
            DB::raw('SUM(payments.amount) as amount'),
        )
            ->groupBy('payments.month');

        $sortField = $request->get('sortField', 'month');
        $sortDirection = $request->get('sortDirection', 'asc');
        $query->orderBy($sortField, $sortDirection);

        $result = $query->get();

        $creatorName = 'All';
        if ($request->filled('created_by')) {
            $creatorName = User::where('id', $request->created_by)->value('name') ?? 'N/A';
        }

        $data = [
            'school' => $school,
            'year' => $request->year,
            'sessionyear_id' => $request->sessionyear_id,
            'sessionyear_name' => $sessionyear_name,
            'MonthlyReport' => null,
            'YearlyReport' => $request->YearlyReport,
            'payment_type' => $request->payment_type ?? null,
            'creator' => $creatorName,
            'result' => $result,
            'date' => date('m/d/Y'),
        ];

        return $this->streamPdf('pdf.payment_report_by_month', $data, 'payment_report_by_month.pdf', 'a4', 'portrait');
    }
}
