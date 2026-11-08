<?php

namespace App\Services\PdfService;

use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GenerateInvoiceDueReportPDFService extends PdfServiceBase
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

        $school = $this->resolveSchool($schoolUsername);

        $query = Invoice::query();
        $query->join('enrolls', 'invoices.enroll_id', '=', 'enrolls.id');
        $query->select(
            'invoices.enroll_id',
            'enrolls.roll',
            DB::raw('SUM(invoices.amount) as amount'),
            DB::raw('JSON_ARRAYAGG(invoices.`desc`) as due_descriptions')
        );
        $query->with([
            'student',
            'enroll.sessionyear:id,sessionyear_name',
            'enroll.programyear:id,programyear_name',
            'enroll.level:id,level_name',
            'enroll.faculty:id,faculty_name',
            'enroll.department:id,department_name',
            'enroll.section:id,section_name',
        ]);
        $query->where('invoices.school_username', $schoolUsername);
        $query->where('invoices.payment_status', 0);
        $query->where('enrolls.enroll_status', 1);
        $query->where('enrolls.sessionyear_id', $request->sessionyear_id);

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
                $query->where('enrolls.' . $field, $request->$field);
            }
        }

        if ($request->filled('feetype_id')) {
            $query->where('invoices.feetype_id', $request->feetype_id);
        }

        $query->groupBy('invoices.enroll_id');

        $sortField = $request->get('sortField', 'roll');
        $sortDirection = $request->get('sortDirection', 'asc');

        if ($sortField === 'roll') {
            // Natural-style sorting for roll strings:
            // numeric rolls (e.g. 1, 2, 43) are sorted numerically,
            // non-numeric rolls (e.g. P-01) are sorted lexicographically.
            $query->orderByRaw("
                CASE
                    WHEN enrolls.roll REGEXP '^[0-9]+$' THEN 0
                    ELSE 1
                END {$sortDirection},
                CASE
                    WHEN enrolls.roll REGEXP '^[0-9]+$' THEN CAST(enrolls.roll AS UNSIGNED)
                    ELSE NULL
                END {$sortDirection},
                enrolls.roll {$sortDirection}
            ");
        } else {
            $query->orderBy($sortField, strtolower($sortDirection));
        }

        $result = $query->get();

        $result->transform(function ($item) {
            $descriptions = $item->due_descriptions;
            if (is_string($descriptions)) {
                $decoded = json_decode($descriptions, true);
                $item->due_descriptions = is_array($decoded) ? $decoded : [];
            } elseif (!is_array($descriptions)) {
                $item->due_descriptions = [];
            }

            return $item;
        });

        $data = [
            'sessionyear_id' => $request->sessionyear_id ?? null,
            'programyear_id' => $request->programyear_id ?? null,
            'level_id' => $request->level_id ?? null,
            'faculty_id' => $request->faculty_id ?? null,
            'department_id' => $request->department_id ?? null,
            'section_id' => $request->section_id ?? null,
            'school' => $school,
            'result' => $result,
            'date' => date('d-m-Y'),
        ];

        if ($result->count() > 350) {
            return response()->json([
                'message' => 'The number of records is too large to generate a PDF. Please refine your search criteria. Maximum 350 Records Allowed',
                'status' => 'error',
                'total_records' => $result->count(),
            ], 400);
        }

        return $this->streamPdf('pdf.invoice_due_report', $data, 'invoice_due_report.pdf', 'a4', 'landscape');
    }
}
