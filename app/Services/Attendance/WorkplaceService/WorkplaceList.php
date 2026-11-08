<?php

namespace App\Services\Attendance\WorkplaceService;

use App\Models\Workplace;
use Illuminate\Http\Request;

class WorkplaceList
{
    public function handle(Request $request, $school_username)
    {
        $query = Workplace::query();
        $query->where('school_username', $school_username);

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('workplace_name', 'like', "%$search%")
                    ->orWhere('workplace_status', 'like', "%$search%");
            });
        }

        if ($request->has('status')) {
            $query->where('workplace_status', $request->status);
        }

        if ($request->has('viewById')) {
            $query->where('id', $request->viewById);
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
