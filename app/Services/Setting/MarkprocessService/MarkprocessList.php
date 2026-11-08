<?php

namespace App\Services\Setting\MarkprocessService;

use App\Models\Markprocess;
use Illuminate\Http\Request;

class MarkprocessList
{
    public function handle(Request $request, $school_username)
    {
        $query = Markprocess::query();
        $query->with([
            'programyear:id,programyear_name',
            'level:id,level_name',
            'faculty:id,faculty_name',
            'department:id,department_name',
        ]);
        $query->where('school_username', $school_username);

        $filters = [
            'programyear_id',
            'level_id',
            'faculty_id',
            'department_id',
            'mark_convert_status',
            'teacher_submit_status',
            'is_full_submit_marksheet_show',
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
