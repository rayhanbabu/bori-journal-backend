<?php

namespace App\Services\SmsService;

use App\Models\Sms;
use Illuminate\Http\Request;

class SmsList
{
    public function handle(Request $request, $school_username)
    {
        $query = Sms::query()
            ->where('school_username', $school_username)
            ->with(
                'student:id,english_name,user_id',
                'employee:id,english_name,user_id',
                'employee.user:id,phone,sms_phone',
                'school:id,school_username,english_name,full_address,eiin'
            );

        $filters = [
            'viewById' => 'id',
            'sms_category' => 'sms_category',
            'student_id' => 'student_id',
            'employee_id' => 'employee_id',
            'phone_number' => 'phone_number',
            'status' => 'status',
            'date' => 'date',
            'smsgroup_id' => 'smsgroup_id',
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
                $q->where('student_id', 'like', "%$search%")
                    ->orWhere('employee_id', 'like', "%$search%")
                    ->orWhere('phone_number', 'like', "%$search%")
                    ->orWhere('message', 'like', "%$search%");
            });
        }

        $sortField = $request->get('sortField', 'id');
        $sortDirection = $request->get('sortDirection', 'asc');
        $query->orderBy($sortField, $sortDirection);

        $perPage = (int) $request->input('perPage', 10);
        $page = (int) $request->input('page', 1);

        $result = $query->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'data' => $result->items(),
            'total' => $result->total(),
            'per_page' => $result->perPage(),
            'current_page' => $result->currentPage(),
            'last_page' => $result->lastPage(),
        ]);
    }
}
