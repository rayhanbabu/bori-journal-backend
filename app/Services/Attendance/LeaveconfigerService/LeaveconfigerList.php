<?php

namespace App\Services\Attendance\LeaveconfigerService;

use App\Models\Leaveconfiger;
use Illuminate\Http\Request;

class LeaveconfigerList
{
    public function handle(Request $request, $school_username)
    {
        $query = Leaveconfiger::query();
        $query->with(['leavecategory', 'leavepolicy']);
        $query->where('school_username', $school_username);

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('max_leave_day', 'like', "%$search%")
                    ->orWhereHas('leavecategory', function ($categoryQuery) use ($search) {
                        $categoryQuery->where('leavecategory_name', 'like', "%$search%");
                    })
                    ->orWhereHas('leavepolicy', function ($policyQuery) use ($search) {
                        $policyQuery->where('leavepolicy_name', 'like', "%$search%");
                    });
            });
        }

        if ($request->has('leavecategory_id')) {
            $query->where('leavecategory_id', $request->leavecategory_id);
        }

        if ($request->has('leavepolicy_id')) {
            $query->where('leavepolicy_id', $request->leavepolicy_id);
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
