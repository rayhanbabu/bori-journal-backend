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
use App\Models\Volume;
use App\Models\Issue;
use App\Models\Archive;
use App\Models\Articletype;
use App\Models\Supplementaryfile;
use App\Models\Contribution;
use App\Models\University;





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
                         'designation:id,designation_name,designation_bangla_name,designation_status',
                    ])->where('school_username', $school_username);

                    $filters = [
                         'designation_id',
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
                              $q->where('name', 'like', "%$search%")
                              ->orWhere('title', 'like', "%$search%")
                              ->orWhere('country', 'like', "%$search%")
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

                    // Sorting (only real columns)
                    $allowedSortFields = ['id', 'name', 'title', 'designation_id', 'created_at'];
                    $sortField = in_array($request->get('sortField'), $allowedSortFields, true) ? $request->get('sortField') : 'id';
                    $sortDirection = strtolower($request->get('sortDirection', 'asc')) === 'desc' ? 'desc' : 'asc';
                    $query->orderBy($sortField, $sortDirection);

                    $perPage = (int) $request->input('perPage', 10);
                    $page = (int) $request->input('page', 1);
                    $perPage = ($perPage > 100) ? 100 : max($perPage, 1); // 1 to 100 per page

                    $result = $query->paginate($perPage, ['*'], 'page', $page);

                    return response()->json([
                         'data' => $result->items(),
                         'total' => $result->total(),
                         'per_page' => $result->perPage(),
                         'current_page' => $result->currentPage(),
                         'last_page' => $result->lastPage(),
                    ]);

       }


     // Public: active volumes of this journal
     public function volume(Request $request, $school_username)
     {
          $query = Volume::select('id', 'volume_name', 'serial')
               ->where('school_username', $school_username)
               ->where('status', 1);

          // Search
          if ($request->filled('search')) {
               $query->where('volume_name', 'like', '%' . $request->search . '%');
          }

          // View By Id
          if ($request->filled('viewById')) {
               $query->where('id', $request->viewById);
          }

          // Sorting (only real columns): by serial, then id
          $allowedSortFields = ['id', 'volume_name', 'serial'];
          $sortField = in_array($request->get('sortField'), $allowedSortFields, true) ? $request->get('sortField') : 'serial';
          $sortDirection = strtolower($request->get('sortDirection', 'asc')) === 'desc' ? 'desc' : 'asc';
          $query->orderBy($sortField, $sortDirection)->orderBy('id', $sortDirection);

          // Pagination
          $perPage = (int) $request->input('perPage', 20);
          $page = (int) $request->input('page', 1);
          $perPage = ($perPage > 100) ? 100 : max($perPage, 1); // 1 to 100 per page

          $result = $query->paginate($perPage, ['*'], 'page', $page);

          return response()->json([
               'data' => $result->items(),
               'total' => $result->total(),
               'current_page' => $result->currentPage(),
               'last_page' => $result->lastPage(),
               'per_page' => $result->perPage(),
          ]);
     }


     // Public: active issues of this journal
     public function issue(Request $request, $school_username)
     {
          $query = Issue::select('id', 'issue_name', 'serial')
               ->where('school_username', $school_username)
               ->where('status', 1);

          // Search
          if ($request->filled('search')) {
               $query->where('issue_name', 'like', '%' . $request->search . '%');
          }

          // View By Id
          if ($request->filled('viewById')) {
               $query->where('id', $request->viewById);
          }

          // Sorting (only real columns): by serial, then id
          $allowedSortFields = ['id', 'issue_name', 'serial'];
          $sortField = in_array($request->get('sortField'), $allowedSortFields, true) ? $request->get('sortField') : 'serial';
          $sortDirection = strtolower($request->get('sortDirection', 'asc')) === 'desc' ? 'desc' : 'asc';
          $query->orderBy($sortField, $sortDirection)->orderBy('id', $sortDirection);

          // Pagination
          $perPage = (int) $request->input('perPage', 20);
          $page = (int) $request->input('page', 1);
          $perPage = ($perPage > 100) ? 100 : max($perPage, 1); // 1 to 100 per page

          $result = $query->paginate($perPage, ['*'], 'page', $page);

          return response()->json([
               'data' => $result->items(),
               'total' => $result->total(),
               'current_page' => $result->currentPage(),
               'last_page' => $result->lastPage(),
               'per_page' => $result->perPage(),
          ]);
     }


     // Public: published articles of this journal
     public function archive(Request $request, $school_username)
     {
          $query = Archive::select(
                    'id', 'school_username', 'volume_id', 'issue_id', 'submission_id',
                    'title', 'abstract', 'keywords', 'submission_file', 'page_number', 'publish_date'
               )
               ->with([
                    'volume:id,volume_name',
                    'issue:id,issue_name',
                    // Public author list: no email
                    'archiveauthors' => function ($q) {
                         $q->select('id', 'submission_id', 'serial', 'name', 'institution', 'contribution_id')
                              ->with('contribution:id,contribution_name')
                              ->orderBy('serial')
                              ->orderBy('id');
                    },
               ])
               ->where('school_username', $school_username)
               ->where('publish_status', 'Published');

          // Search: title, keywords, author name
          if ($request->filled('search')) {
               $search = $request->search;
               $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%$search%")
                         ->orWhere('keywords', 'like', "%$search%")
                         ->orWhereHas('archiveauthors', function ($q) use ($search) {
                              $q->where('name', 'like', "%$search%");
                         });
               });
          }

          $filters = [
               'volume_id',
               'issue_id',
               'viewById' => 'id',
               'issue_id',
               'volume_id',

          ];

          foreach ($filters as $requestKey => $dbColumn) {
               if (is_int($requestKey)) $requestKey = $dbColumn;
               if ($request->filled($requestKey)) {
                    $query->where($dbColumn, $request->$requestKey);
               }
          }

          // Sorting (only real columns): newest publish date first by default
          $allowedSortFields = ['id', 'title', 'page_number', 'publish_date'];
          $sortField = in_array($request->get('sortField'), $allowedSortFields, true) ? $request->get('sortField') : 'publish_date';
          $sortDirection = in_array($request->get('sortField'), $allowedSortFields, true)
               ? (strtolower($request->get('sortDirection', 'asc')) === 'desc' ? 'desc' : 'asc')
               : 'desc';
          $query->orderBy($sortField, $sortDirection)->orderBy('id', 'desc');

          // Pagination
          $perPage = (int) $request->input('perPage', 10);
          $page = (int) $request->input('page', 1);
          $perPage = ($perPage > 100) ? 100 : max($perPage, 1); // 1 to 100 per page

          $result = $query->paginate($perPage, ['*'], 'page', $page);

          return response()->json([
               'data' => $result->items(),
               'total' => $result->total(),
               'current_page' => $result->currentPage(),
               'last_page' => $result->lastPage(),
               'per_page' => $result->perPage(),
          ]);
     }


     // Public: active article types of this journal
     public function articletype(Request $request, $school_username)
     {
          return $this->activeSettingList($request, $school_username, Articletype::class, 'article_type_name');
     }

     // Public: active supplementary file types of this journal
     public function supplementaryfile(Request $request, $school_username)
     {
          return $this->activeSettingList($request, $school_username, Supplementaryfile::class, 'file_name');
     }

     // Public: active author contribution roles of this journal
     public function contribution(Request $request, $school_username)
     {
          return $this->activeSettingList($request, $school_username, Contribution::class, 'contribution_name');
     }

     // Public: active universities of this journal
     public function university(Request $request, $school_username)
     {
          return $this->activeSettingList($request, $school_username, University::class, 'university_name');
     }

     // Shared list for simple setting tables (name + serial + status)
     private function activeSettingList(Request $request, $school_username, string $model, string $nameField)
     {
          $query = $model::select('id', $nameField, 'serial')
               ->where('school_username', $school_username)
               ->where('status', 1);

          // Search
          if ($request->filled('search')) {
               $query->where($nameField, 'like', '%' . $request->search . '%');
          }

          // View By Id
          if ($request->filled('viewById')) {
               $query->where('id', $request->viewById);
          }

          // Sorting (only real columns): by serial, then id
          $allowedSortFields = ['id', $nameField, 'serial'];
          $sortField = in_array($request->get('sortField'), $allowedSortFields, true) ? $request->get('sortField') : 'serial';
          $sortDirection = strtolower($request->get('sortDirection', 'asc')) === 'desc' ? 'desc' : 'asc';
          $query->orderBy($sortField, $sortDirection)->orderBy('id', $sortDirection);

          // Pagination
          $perPage = (int) $request->input('perPage', 100);
          $page = (int) $request->input('page', 1);
          $perPage = ($perPage > 100) ? 100 : max($perPage, 1); // 1 to 100 per page

          $result = $query->paginate($perPage, ['*'], 'page', $page);

          return response()->json([
               'data' => $result->items(),
               'total' => $result->total(),
               'current_page' => $result->currentPage(),
               'last_page' => $result->lastPage(),
               'per_page' => $result->perPage(),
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




}
