<?php

namespace App\Services\Attendance\LeaveapplyService;

use App\Models\Leaveapply;
use Illuminate\Http\Request;

class LeaveapplyList
{
    public function handle(Request $request, $school_username)
    {
        $query = Leaveapply::query();
        $query->with(['user:id,name,username',  'leavepolicy:id,leavepolicy_name' ,'leavecategory:id,leavecategory_name']);
        $query->where('school_username', $school_username);

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('reason', 'like', "%$search%")
                    ->orWhere('apply_status', 'like', "%$search%")
                    ->orWhere('apply_type', 'like', "%$search%")
                    ->orWhereHas('leavecategory', function ($categoryQuery) use ($search) {
                        $categoryQuery->where('leavecategory_name', 'like', "%$search%");
                    })
                    ->orWhereHas('leavepolicy', function ($policyQuery) use ($search) {
                        $policyQuery->where('leavepolicy_name', 'like', "%$search%");
                    })
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%$search%");
                    })
                    ->orWhereHas('employee', function ($employeeQuery) use ($search) {
                        $employeeQuery->where('english_name', 'like', "%$search%")
                            ->orWhere('bangla_name', 'like', "%$search%");
                    });
            });
        }

        $employee_id = $request->employee_id??null;

        $unauthorized = authorize_role($school_username, $employee_id);
        if (!$unauthorized) {
            return response()->json([
                'message' => 'You are not authorized to view leave apply list',
            ], 403);
        }

        if ($request->has('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->has('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }

        if ($request->has('leavecategory_id')) {
            $query->where('leavecategory_id', $request->leavecategory_id);
        }

        if ($request->has('leavepolicy_id')) {
            $query->where('leavepolicy_id', $request->leavepolicy_id);
        }

        if ($request->has('apply_status')) {
            $query->where('apply_status', $request->apply_status);
        }

        if ($request->has('apply_type')) {
            $query->where('apply_type', $request->apply_type);
        }

        if ($request->has('from_date')) {
            $query->whereDate('from_date', '>=', $request->from_date);
        }

        if ($request->has('to_date')) {
            $query->whereDate('to_date', '<=', $request->to_date);
        }

        if ($request->has('viewById')) {
            $query->where('id', $request->viewById);
        }

        $sortField = $request->get('sortField', 'id');
        $sortDirection = $request->get('sortDirection', 'desc');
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
