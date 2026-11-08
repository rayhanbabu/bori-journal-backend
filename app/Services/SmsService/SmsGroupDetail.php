<?php

namespace App\Services\SmsService;

use App\Models\Sms;
use App\Models\Smsgroup;
use Illuminate\Http\Request;

class SmsGroupDetail
{
    public function handle(Request $request, $school_username, $smsgroup_id)
    {
        $smsgroup = Smsgroup::with(
            [
                 'sessionyear:id,sessionyear_name',
                 'programyear:id,programyear_name',
                 'level:id,level_name',
                 'faculty:id,faculty_name',
                 'department:id,department_name',
                 'section:id,section_name',
                 'created_by:id,name',
            ]
        )->where('id', $smsgroup_id)
            ->where('school_username', $school_username)
            ->first();

        if (!$smsgroup) {
            return response()->json([
                'message' => 'SMS group not found',
            ], 404);
        }

        $query = Sms::query()
            ->where('smsgroup_id', $smsgroup_id)
            ->with(
                'student:id,english_name,user_id',
                'employee:id,english_name,user_id',
                'employee.user:id,phone,sms_phone'
            );

        $filters = [
            'viewById' => 'id',
            'status' => 'status',
        ];

        foreach ($filters as $requestKey => $dbColumn) {
            if (is_int($requestKey)) {
                $requestKey = $dbColumn;
            }
            if ($request->filled($requestKey)) {
                $query->where($dbColumn, $request->$requestKey);
            }
        }
 
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('message', 'like', "%$search%")
                    ->orWhere('employee_id', 'like', "%$search%")
                    ->orWhere('phone_number', 'like', "%$search%")
                    ->orWhere('student_id', 'like', "%$search%");
            });
        }

        $sortField = $request->get('sortField', 'id');
        $sortDirection = $request->get('sortDirection', 'asc');
        $query->orderBy($sortField, $sortDirection);

        $perPage = (int) $request->input('perPage', 10);
        $page = (int) $request->input('page', 1);

        $result = $query->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'smsgroup' => $smsgroup,
            'data' => $result->items(),
            'total' => $result->total(),
            'per_page' => $result->perPage(),
            'current_page' => $result->currentPage(),
            'last_page' => $result->lastPage(),
        ]);
    }
}
