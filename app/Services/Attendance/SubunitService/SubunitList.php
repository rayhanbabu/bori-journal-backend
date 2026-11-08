<?php

namespace App\Services\Attendance\SubunitService;

use App\Models\Subunit;
use Illuminate\Http\Request;

class SubunitList
{
    public function handle(Request $request, $school_username)
    {
        $query = Subunit::query();
        $query->where('school_username', $school_username);

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('subunit_name', 'like', "%$search%")
                    ->orWhere('subunit_status', 'like', "%$search%");
            });
        }

        if ($request->has('status')) {
            $query->where('subunit_status', $request->status);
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
