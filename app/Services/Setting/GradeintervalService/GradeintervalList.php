<?php

namespace App\Services\Setting\GradeintervalService;

use App\Models\Gradeinterval;
use Illuminate\Http\Request;

class GradeintervalList
{
    public function handle(Request $request, $school_username)
    {
        $query = Gradeinterval::query();
        $query->where('school_username', $school_username);

        // Apply filters
        $filters = [
            'grade',
        ];

        foreach ($filters as $requestKey => $dbColumn) {
            if (is_int($requestKey)) $requestKey = $dbColumn;
            if ($request->filled($requestKey)) {
                $query->where($dbColumn, $request->$requestKey);
            }
        }

        // Sorting
        $sortField = $request->get('sortField', 'id');
        $sortDirection = $request->get('sortDirection', 'asc');
        $query->orderBy($sortField, $sortDirection);

        // Pagination
        $perPage = (int) $request->input('perPage', 10);
        $page = (int) $request->input('page', 1);
        $perPage = ($perPage > 100) ? 100 : $perPage; // Max 100 per page

        // Apply pagination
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
