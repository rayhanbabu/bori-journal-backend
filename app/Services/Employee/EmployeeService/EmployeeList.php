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
        'gender',
        'blood_group',
        'relationship',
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
               $q->where('bangla_name', 'like', "%$search%")
                 ->orWhere('english_name', 'like', "%$search%")
                 ->orWhere('index_number', 'like', "%$search%")
                 ->orWhere('tin_number', 'like', "%$search%")
                 ->orWhere('father_name', 'like', "%$search%")
                 ->orWhere('mother_name', 'like', "%$search%")
                 ->orWhere('spouse_name', 'like', "%$search%")
                 ->orWhere('present_address', 'like', "%$search%")
                 ->orWhere('biography', 'like', "%$search%")
                 ->orWhere('biography_bn', 'like', "%$search%")
                 ->orWhereHas('user', function ($q) use ($search) {
                     $q->where('name', 'like', "%$search%")
                        ->orWhere('email', 'like', "%$search%")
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
