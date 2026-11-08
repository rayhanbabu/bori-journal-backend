<?php

namespace App\Services\StudentAccount\PaymentService;

use App\Models\Payment;
use App\Models\Invoice;
use App\Models\Enroll;
use Illuminate\Http\Request;
use App\Http\Resources\PaymentReportResource;

class PaymentReport
{ 

  public function handle(Request $request, $school_username)
  {
    // Base Query
    $query = Invoice::query()
        ->join('enrolls', 'invoices.enroll_id', '=', 'enrolls.id')
        ->join('students', 'enrolls.student_id', '=', 'students.id')
        ->leftJoin('sessionyears', 'enrolls.sessionyear_id', '=', 'sessionyears.id')
        ->leftJoin('programyears', 'enrolls.programyear_id', '=', 'programyears.id')
        ->leftJoin('levels', 'enrolls.level_id', '=', 'levels.id')
        ->leftJoin('faculties', 'enrolls.faculty_id', '=', 'faculties.id')
        ->leftJoin('departments', 'enrolls.department_id', '=', 'departments.id')
        ->leftJoin('sections', 'enrolls.section_id', '=', 'sections.id')
        ->where('invoices.school_username', $school_username)
        ->where('enrolls.enroll_status', 1);

    // Filters (optimized)
     foreach ([
         'sessionyear_id',
         'programyear_id',
         'level_id',
         'faculty_id',
         'department_id',
         'section_id',
         'student_id',
         'roll',
     ] as $field) {
         if ($request->filled($field)) {
             $query->where("enrolls.$field", $request->$field);
         }
    }

    // Search
    if ($request->filled('search')) {
        $search = $request->search;
        $query->where(function ($q) use ($search) {
            $q->where('enrolls.student_id', $search);
        });
    }

    // View by ID
    if ($request->filled('viewById')) {
        $query->where('invoices.id', $request->viewById);
    }

    // Payment status
    if ($request->filled('payment_status')) {
        $query->where('invoices.payment_status', $request->payment_status);
    }

     // Payment status
    if ($request->filled('enroll_id')) {
        $query->where('enrolls.id', $request->enroll_id);
    }

  
    // Pagination setup
    $perPage = min((int) $request->input('perPage', 20), 100);
    $page = (int) $request->input('page', 1);

    // Select + Aggregation (same logic)
    $query->selectRaw("
        enrolls.student_id, 
        MAX(students.english_name) as english_name,
        MAX(students.bangla_name) as bangla_name,
        MAX(enrolls.roll) as roll,
        MAX(invoices.enroll_id) as enroll_id, 
        SUM(invoices.amount) as invoice_amount, 
        SUM(invoices.waiver_amount) as waiver_amount, 
        SUM(invoices.total_amount) as net_invoice_amount, 
        COUNT(*) as total_invoices,
        MAX(enrolls.sessionyear_id) as sessionyear_id, 
        MAX(sessionyears.sessionyear_name) as sessionyear_name,
        MAX(enrolls.programyear_id) as programyear_id,
        MAX(programyears.programyear_name) as programyear_name,
        MAX(enrolls.level_id) as level_id,
        MAX(levels.level_name) as level_name,
        MAX(enrolls.faculty_id) as faculty_id,
        MAX(faculties.faculty_name) as faculty_name,
        MAX(enrolls.department_id) as department_id,
        MAX(departments.department_name) as department_name,
        MAX(enrolls.section_id) as section_id,
        MAX(sections.section_name) as section_name,
        SUM(invoices.partial_payment) as partial_payment, 
        SUM(CASE WHEN invoices.payment_status = '1' AND invoices.partial_payment = '0' THEN invoices.total_amount ELSE 0 END) as full_payment,
        (
            SUM(invoices.partial_payment) + 
            SUM(CASE WHEN invoices.payment_status = '1' AND invoices.partial_payment = '0' THEN invoices.total_amount ELSE 0 END)
        ) as total_payment,
        (
            SUM(invoices.total_amount) - 
            (
                SUM(invoices.partial_payment) + 
                SUM(CASE WHEN invoices.payment_status = '1' AND invoices.partial_payment = '0' THEN invoices.total_amount ELSE 0 END)
            )
        ) as total_due_amount
    ")
    ->groupBy('invoices.enroll_id');

    // Execute pagination
    $paginated = $query->paginate($perPage, ['*'], 'page', $page);

    // Transform (clean version)
    $paginated->getCollection()->transform(function ($item) {
        foreach ([
            'student_id','invoice_amount','waiver_amount',
            'net_invoice_amount','total_invoices','sessionyear_id',
            'programyear_id','level_id','faculty_id','department_id',
            'section_id','partial_payment','full_payment',
            'total_payment','total_due_amount'
        ] as $field) {
            $item->$field = (int) $item->$field;
        }
        // Keep roll as string (e.g. P-01); (int) cast would turn it into 0
        $item->roll = $item->roll !== null ? (string) $item->roll : null;
        return $item;
    });

    // Final response
    return response()->json([
        'data' => $paginated->items(),
        'total' => $paginated->total(),
        'per_page' => $paginated->perPage(),
        'current_page' => $paginated->currentPage(),
        'last_page' => $paginated->lastPage(),
    ]);
}

}
