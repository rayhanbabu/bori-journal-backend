<?php

namespace App\Services\Employee\EmployeefileService;

use App\Models\Employeefile;
use Illuminate\Http\Request;

class EmployeefileList
{
    public function handle(Request $request, $school_username)
    {
        $query = Employeefile::query()
            ->with('employee:id,english_name,user_id')
            ->where('school_username', $school_username);

        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }

        if ($request->filled('viewById')) {
            $query->where('id', $request->viewById);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('file_name', 'like', "%{$search}%")
                    ->orWhere('file', 'like', "%{$search}%");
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
        ]);
    }
}
