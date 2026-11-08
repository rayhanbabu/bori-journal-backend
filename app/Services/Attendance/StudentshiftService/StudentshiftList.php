<?php

namespace App\Services\Attendance\StudentshiftService;

use App\Models\Studentshift;
use Illuminate\Http\Request;

class StudentshiftList
{
    public function handle(Request $request, $school_username)
    {
        $query = Studentshift::query();
        $query->with([
            'shift:id,shift_name',
            'sessionyear:id,sessionyear_name',
            'programyear:id,programyear_name',
            'level:id,level_name',
            'faculty:id,faculty_name',
            'department:id,department_name',
            'section:id,section_name',
        ]);
        $query->where('school_username', $school_username);

        $filters = [
            'shift_id',
            'sessionyear_id',
            'programyear_id',
            'level_id',
            'faculty_id',
            'department_id',
            'section_id',
            'attendance_default_status',
            'studentshift_status',
        ];

        foreach ($filters as $requestKey => $dbColumn) {
            if (is_int($requestKey)) {
                $requestKey = $dbColumn;
            }
            if ($request->filled($requestKey)) {
                $query->where($dbColumn, $request->$requestKey);
            }
        }

        $sortField = $request->get('sortField', 'id');
        $sortDirection = $request->get('sortDirection', 'asc');
        $query->orderBy($sortField, $sortDirection);

        $perPage = (int) $request->input('perPage', 10);
        $page = (int) $request->input('page', 1);
        $perPage = ($perPage > 100) ? 100 : $perPage;

        $result = $query->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'data' => $result->items(),
            'total' => $result->total(),
            'current_page' => $result->currentPage(),
            'last_page' => $result->lastPage(),
            'per_page' => $result->perPage(),
        ]);
    }
}
