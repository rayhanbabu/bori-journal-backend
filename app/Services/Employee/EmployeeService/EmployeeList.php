<?php

namespace App\Services\Employee\EmployeeService;

use App\Models\Employee;
use Illuminate\Http\Request;
use App\Http\Resources\EmployeeResource;

class EmployeeList
{
   
public function handle(Request $request,$school_username) {
        $query = Employee::with([
            'user:id,name,email,phone,username,profile_picture,status',
            'deviceuser' => function ($q) use ($school_username) {
                $q->select('id', 'user_id', 'school_username', 'device_user_id', 'user_type')
                    ->where('school_username', $school_username)
                    ->where('user_type', 'Employee');
            },
            'religion:id,religion_name',
            'workplace:id,workplace_name',
            'unit:id,unit_name',
            'subunit:id,subunit_name',
            'designation:id,designation_name,designation_bangla_name,designation_status',
            'leavepolicy:id,leavepolicy_name',
            'shiftgroup:id,shiftgroup_name',
        ])->where('school_username', $school_username);
              
        $query->where('school_username', $school_username);

    $filters = [
        'designation_id',
        'workplace_id',
        'unit_id',
        'subunit_id',
        'shift_id',
        'leavepolicy_id',
        'viewById' => 'id',
        'employee_type',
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

       if ($request->has('status')) {
           $query->whereHas('user', function ($q) use ($request) {
              $q->where('status', $request->status);
           });
         }

        $sortField = $request->get('sortField', 'id');
        $sortDirection = $request->get('sortDirection', 'asc');
        $query->orderBy($sortField, $sortDirection);

        $perPage = (int) $request->input('perPage', 10);
        $page = (int) $request->input('page', 1);
       
        $result = $query->paginate($perPage, ['*'], 'page', $page);

        $data = collect($result->items())->map(function ($employee) {
            $item = $employee->toArray();
            $item['device_user_id'] = $employee->deviceuser?->device_user_id;
            unset($item['deviceuser']);

            return $item;
        });

        return response()->json([
            'data' => $data,
            'total' => $result->total(),
             'per_page' => $result->perPage(),
             'current_page' => $result->currentPage(),
             'last_page' => $result->lastPage(),
        ]);
    }
}
