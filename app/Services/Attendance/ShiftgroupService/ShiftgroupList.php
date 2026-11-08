<?php

namespace App\Services\Attendance\ShiftgroupService;

use App\Models\Shiftgroup;
use Illuminate\Http\Request;

class ShiftgroupList
{
    public function handle(Request $request, $school_username)
    {
        $query = Shiftgroup::query();
        $query->where('school_username', $school_username);

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('shiftgroup_name', 'like', "%$search%")
                    ->orWhere('shiftgroup_status', 'like', "%$search%");
            });
        }

        if ($request->has('status')) {
            $query->where('shiftgroup_status', $request->status);
        }

        if ($request->has('shiftgroup_isdefault')) {
            $query->where('shiftgroup_isdefault', $request->shiftgroup_isdefault);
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
