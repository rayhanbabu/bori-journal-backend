<?php

namespace App\Services\StudentAccount\WaiverService;

use App\Models\Waiver;
use Illuminate\Http\Request;

class WaiverList
{
    public function handle(Request $request, $school_username)
    {
        $query = Waiver::with([
            'enroll:id,student_id,roll,sessionyear_id,programyear_id,level_id,faculty_id,department_id,section_id',
            'enroll.student:id,english_name',
            'enroll.sessionyear:id,sessionyear_name',
            'enroll.programyear:id,programyear_name',
            'enroll.level:id,level_name',
            'enroll.faculty:id,faculty_name',
            'enroll.department:id,department_name',
            'enroll.section:id,section_name',
            'waiverinvoices.invoice:id,fee_id,feetype_id,desc,amount,total_amount,payment_status',
            'requestBy:id,name',
            'approvedBy:id,name',
            'creator:id,name',
        ])->where('school_username', $school_username);

        $filters = [
            'enroll_id',
            'waiver_status',
            'waiver_request_by',
            'waiver_approved_by',
            'viewById' => 'id',
        ];

        foreach ($filters as $requestKey => $dbColumn) {
            if (is_int($requestKey)) {
                $requestKey = $dbColumn;
            }
            if ($request->filled($requestKey)) {
                $query->where($dbColumn, $request->$requestKey);
            }
        }

        if (
            $request->filled('sessionyear_id') ||
            $request->filled('programyear_id') ||
            $request->filled('level_id') ||
            $request->filled('faculty_id') ||
            $request->filled('department_id') ||
            $request->filled('section_id') ||
            $request->filled('student_id')
        ) {
            $query->whereHas('enroll', function ($q) use ($request) {
                foreach (['sessionyear_id', 'programyear_id', 'level_id', 'faculty_id', 'department_id', 'section_id', 'student_id'] as $field) {
                    if ($request->filled($field)) {
                        $q->where($field, $request->$field);
                    }
                }
            });
        }

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('waiver_amount', 'like', "%{$search}%")
                    ->orWhere('waiver_desc', 'like', "%{$search}%");
            });
        }

        $sortField = $request->get('sortField', 'id');
        $sortDirection = $request->get('sortDirection', 'desc');
        $query->orderBy($sortField, $sortDirection);

        $perPage = (int) $request->input('perPage', 20);
        $page = (int) $request->input('page', 1);
        $perPage = ($perPage > 100) ? 100 : $perPage;

        $result = $query->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'data' => $result->items(),
            'total' => $result->total(),
            'per_page' => $result->perPage(),
            'current_page' => $result->currentPage(),
            'last_page' => $result->lastPage(),
            'from' => $result->firstItem(),
            'to' => $result->lastItem(),
        ]);
    }
}
