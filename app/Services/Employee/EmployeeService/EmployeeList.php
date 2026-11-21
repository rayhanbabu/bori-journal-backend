<?php

namespace App\Services\Employee\EmployeeService;

use App\Models\Employee;
use Illuminate\Http\Request;

class EmployeeList
{

public function handle(Request $request,$school_username) {
        $query = Employee::with([
            'user:id,name,email,phone,username,profile_picture',
            'designation:id,designation_name,designation_status',
        ])->where('school_username', $school_username);

    $filters = [
        'designation_id',
        'country',
        'viewById' => 'id',
    ];

      foreach ($filters as $requestKey => $dbColumn) {
         if (is_int($requestKey)) $requestKey = $dbColumn;
         if ($request->filled($requestKey)) {
             $query->where($dbColumn, $request->$requestKey);
          }
       }

      if ($request->has('search')) {
          $search = $request->search;
          $query->where(function ($q) use ($search) {
               $q->where('name', 'like', "%$search%")
                 ->orWhere('title', 'like', "%$search%")
                 ->orWhere('country', 'like', "%$search%")
                 ->orWhereHas('user', function ($q) use ($search) {
                     $q->where('email', 'like', "%$search%")
                        ->orWhere('phone', 'like', "%$search%")
                        ->orWhere('username', 'like', "%$search%");
                 });
              });
         }

        $sortField = $request->get('sortField', 'id');
        $sortDirection = $request->get('sortDirection', 'asc');
        $query->orderBy($sortField, $sortDirection);

        $perPage = (int) $request->input('perPage', 10);
        $page = (int) $request->input('page', 1);
        $perPage = ($perPage > 100) ? 100 : $perPage; // Max 100 per page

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
