<?php

namespace App\Http\Controllers\SchoolPanel\WebsiteContent;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use App\Models\Page;
use App\Models\School;
use App\Models\Pagecategory;
use App\Models\Employee;
use App\Models\Designation;
use App\Models\Unit;





class WebApiController extends Controller
{

          public function school_info(Request $request, $school_username)
          {
          $school = School::with(['user:id,name,email,phone,profile_picture,alternative_phone,secondary_email']) // eager load user fields only
               ->where('school_username', $school_username)
               ->select('school_username', 'bangla_name', 'english_name', 'full_address', 
                'short_address','user_id','eiin','bangla_address','office_time','map_link','counter_name1','counter_name2'
                ,'counter_name3','counter_name4','counter1','counter2','counter3','counter4')->first();

          return response()->json([
               'data' => $school,
          ], 200);
          }


       public function page_category(Request $request,$school_username)
       {

         if ($request->filled('ShowByCategorygroup') && $request->ShowByCategorygroup == 1) {
             $query = Pagecategory::with('children')->with('pages')
             ->where('school_username', $school_username)
              ->whereNull('parent_id');  // fetch root categories only
       }else{
            $query = Pagecategory::with('parent')
            ->where('school_username', $school_username); // fetch child categories only
       }

               

               // Apply filters
               $filters = [
                    'viewById' => 'id',
                    'personal_status' => 'personal_status',
               ];

               foreach ($filters as $requestKey => $dbColumn) {
                    if (is_int($requestKey)) $requestKey = $dbColumn;
                    if ($request->filled($requestKey)) {
                         $query->where($dbColumn, $request->$requestKey);
                    }
               }

               // Search filter
               if ($request->filled('search')) {
                    $search = $request->search;
                    $query->where(function ($q) use ($search) {
                         $q->where('page_category_name', 'like', "%$search%")
                         ->orWhere('status', 'like', "%$search%");
                    });
               }

               // Status filter
               if ($request->filled('status')) {
                    $query->where('status', $request->status);
               }

               // Sorting
               $sortField = $request->get('sortField', 'id');
               $sortDirection = $request->get('sortDirection', 'asc');
               $query->orderBy($sortField, $sortDirection);

               // Pagination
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


        public function page(Request $request,$school_username)
       {

                $query = Page::query();
                $query->with('pageCategory');
                $query->where('school_username', $school_username);

               $filters = [
                    'viewById' => 'id',
                    'page_category_id',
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
                              $q->where('title', 'like', "%$search%")
                              ->orWhere('status', 'like', "%$search%")
                              ->orWhere('phone', 'like', "%$search%")
                              ->orWhere('name', 'like', "%$search%");

                         });
                    }

                    if ($request->has('status')) {
                         $query->where('status', $request->status);
                    }

                    $sortField = $request->get('sortField', 'id');
                    $sortDirection = $request->get('sortDirection', 'asc');
                    $query->orderBy($sortField, $sortDirection);

                    $perPage = (int) $request->input('perPage', 30);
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



      public function employee(Request $request,$school_username)
          {

                    $query = Employee::with([
                         'user:id,name,email,phone,username,profile_picture,status',
                         'religion:id,religion_name',
                          'workplace:id,workplace_name',
                          'unit:id,unit_name',
                          'subunit:id,subunit_name',
                         'designation:id,designation_name,designation_bangla_name,designation_status',
                         'employeefiles:id,employee_id,file,file_name',
                    ])->where('school_username', $school_username);
                         
                    $query->where('school_username', $school_username);

                    $filters = [
                         'designation_id',
                         'religion_id',
                         'workplace_id',
                         'unit_id',
                         'subunit_id',
                         'employee_type',
                         'leavepolicy_id',
                         'sectionyear_id',
                         'viewById' => 'id'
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

                    $sortField = $request->get('sortField', 'serial');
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


     public function employee_designation(Request $request, $school_username){

           $query = Designation::query();
        $query->where('school_username', $school_username);
    
        // Search
        if ($request->has('search')) {
             $search = $request->search;
             $query->where(function ($q) use ($search) {
                $q->where('designation_name', 'like', "%$search%")
                    ->orWhere('designation_status', 'like', "%$search%")
                    ->orWhere('designation_bangla_name', 'like', "%$search%");
             });
         }

        // Filter by status
        if ($request->has('status')) {
                $query->where('designation_status', $request->status);
        }

        // View By Id
        if ($request->has('viewById')) {
            $query->where('id', $request->viewById);
        }

        // Sorting
        $sortField = $request->get('sortField', 'id');
        $sortDirection = $request->get('sortDirection', 'asc');
        $query->orderBy($sortField, $sortDirection);

        // Pagination
        $perPage = (int) $request->input('perPage', 20);
        $page = (int) $request->input('page', 1);
        $perPage = ($perPage > 100) ? 100 : $perPage; // Max 100 per page

        // Apply pagination
        $result = $query->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
            'data' => $result->items(),
            'total' => $result->total(),
            'current_page' => $result->currentPage(),
            'last_page' => $result->lastPage(),
            'per_page' => $result->perPage(),
                  
         ]);
      
     }


     public function employee_unit(Request $request, $school_username){

           $query = Unit::query();
        $query->where('school_username', $school_username);
    
        // Search
        if ($request->has('search')) {
             $search = $request->search;
             $query->where(function ($q) use ($search) {
                $q->where('unit_name', 'like', "%$search%")
                    ->orWhere('unit_status', 'like', "%$search%")
                    ->orWhere('serial', 'like', "%$search%");
             });
         }

        // Filter by status
        if ($request->has('status')) {
                $query->where('unit_status', $request->status);
        }

        // View By Id
        if ($request->has('viewById')) {
            $query->where('id', $request->viewById);
        }

        // Sorting
        $sortField = $request->get('sortField', 'id');
        $sortDirection = $request->get('sortDirection', 'asc');
        $query->orderBy($sortField, $sortDirection);

        // Pagination
        $perPage = (int) $request->input('perPage', 20);
        $page = (int) $request->input('page', 1);
        $perPage = ($perPage > 100) ? 100 : $perPage; // Max 100 per page

        // Apply pagination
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
