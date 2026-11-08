<?php

namespace App\Services\SmsService;

use App\Models\Smsgroup;
use Illuminate\Http\Request;

class SmsGroupList
{
    public function handle(Request $request)
    {
         $school_username = $request->school_username;
         $query = Smsgroup::query(); 
         $query->where('school_username', $school_username)->with(
            [
                 'sessionyear:id,sessionyear_name',
                 'programyear:id,programyear_name',
                 'level:id,level_name',
                 'faculty:id,faculty_name',
                 'department:id,department_name',
                 'section:id,section_name',
                 'created_by:id,name',
            ]
        );

        $filters = [
            'viewById' => 'id',
            'sms_category' => 'sms_category',
            'sessionyear_id' => 'sessionyear_id',
            'programyear_id' => 'programyear_id',
            'level_id' => 'level_id',
            'faculty_id' => 'faculty_id',
            'department_id' => 'department_id',
            'section_id' => 'section_id',
        ];

        if ($request->has('date_from') && $request->has('date_to')) {
            $query->whereBetween('date', [date('Y-m-d', strtotime($request->date_from)), 
            date('Y-m-d', strtotime($request->date_to))]);
        }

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
                    ->orWhere('created_at', 'like', "%$search%");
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
