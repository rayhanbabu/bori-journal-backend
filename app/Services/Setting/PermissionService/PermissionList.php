<?php

namespace App\Services\Setting\PermissionService;

use App\Models\Employeepermission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PermissionList
{

   public function handle(Request $request,$school_username)
     {
        if ($request->has('groupByUser') && $request->groupByUser == 1) {
            return $this->groupByUser($request, $school_username);
        }

        $query = Employeepermission::query()
            ->with('employee_user:id,name,email,phone,username,profile_picture')
            ->where('school_username', $school_username);

        $this->applyFilters($query, $request);

        // Search
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('permission_role', 'like', "%$search%")
                    ->orWhere('employee_user_id', 'like', "%$search%")
                    ->orWhereHas('employee_user', function ($q) use ($search) {
                        $q->where('name', 'like', "%$search%")
                            ->orWhere('email', 'like', "%$search%")
                            ->orWhere('username', 'like', "%$search%");
                    });
            });
        }

        // Sorting
        $sortField = $request->get('sortField', 'id');
        $sortDirection = $request->get('sortDirection', 'asc');
        $query->orderBy($sortField, $sortDirection);

        // Pagination
        $perPage = (int) $request->input('perPage', 10);
        $page = (int) $request->input('page', 1);
        $perPage = ($perPage > 100) ? 100 : $perPage; // Max 100 per page

        $result = $query->paginate($perPage, ['*'], 'page', $page);

          return response()->json([
                'data' =>$result->items(),
                'total' => $result->total(),
                'per_page' => $result->perPage(),
                'current_page' => $result->currentPage(),
                'last_page' => $result->lastPage(),
                'from' => $result->firstItem(),
                'to' => $result->lastItem()
          ]);
       }

    private function groupByUser(Request $request, $school_username)
    {
        $query = Employeepermission::query()
            ->where('school_username', $school_username);

        $this->applyFilters($query, $request);

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('permission_role', 'like', "%$search%")
                    ->orWhere('employee_user_id', 'like', "%$search%")
                    ->orWhereHas('employee_user', function ($q) use ($search) {
                        $q->where('name', 'like', "%$search%")
                            ->orWhere('email', 'like', "%$search%")
                            ->orWhere('username', 'like', "%$search%");
                    });
            });
        }

        $totalPermissions = (clone $query)->count();

        $query->select(
            'employee_user_id',
            DB::raw('COUNT(*) as total_permission')
        )
            ->groupBy('employee_user_id')
            ->with('employee_user:id,name,email,phone,username,profile_picture');

        $sortField = $request->get('sortField', 'employee_user_id');
        $sortDirection = strtolower($request->get('sortDirection', 'asc')) === 'desc' ? 'desc' : 'asc';

        $allowedSortFields = ['employee_user_id', 'total_permission'];
        if (!in_array($sortField, $allowedSortFields, true)) {
            $sortField = 'employee_user_id';
        }

        $query->orderBy($sortField, $sortDirection);

        $perPage = (int) $request->input('perPage', 10);
        $page = (int) $request->input('page', 1);
        $perPage = ($perPage > 100) ? 100 : $perPage;

        $result = $query->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'data' => $result->items(),
            'total' => $result->total(),
            'total_permissions' => $totalPermissions,
            'per_page' => $result->perPage(),
            'current_page' => $result->currentPage(),
            'last_page' => $result->lastPage(),
            'from' => $result->firstItem(),
            'to' => $result->lastItem(),
        ]);
    }

    private function applyFilters($query, Request $request): void
    {
        $filters = [
            'viewById' => 'id',
            'permission_role',
            'employee_user_id',
        ];

        foreach ($filters as $requestKey => $dbColumn) {
            if (is_int($requestKey)) {
                $requestKey = $dbColumn;
            }
            if ($request->filled($requestKey)) {
                $query->where($dbColumn, $request->$requestKey);
            }
        }
    }
}
