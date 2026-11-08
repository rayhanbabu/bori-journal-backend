<?php
namespace App\Http\Controllers\SchoolPanel\Course;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Course;
use App\Models\Courseuser;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Exception;
use App\Models\Coursecontent;



class CourseuserController extends Controller
{

    
public function course_view(Request $request,$school_username)    
    {
        $query = Course::query();
        $query->with(['coursecategory', 'instructor:id,name,profile_picture']);
        $query->where('school_username', $school_username);
    
        // Search
        if ($request->has('search')) {
             $search = $request->search;
             $query->where(function ($q) use ($search) {
                $q->where('course_name', 'like', "%$search%")
                    ->orWhere('course_status', 'like', "%$search%");
             });
         }

        // Filter by status
        if ($request->filled('status')) {
                $query->where('course_status', $request->status);
        }

           // Filter by status
        if ($request->filled('coursecategory_id')) {
                $query->where('coursecategory_id', $request->coursecategory_id);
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
        $perPage = (int) $request->input('perPage', 10);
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


    public function course_detail(Request $request,$school_username, $id)    
     {

         $course = Course::with([
                'coursecategory',
                'instructor:id,name,profile_picture',
                'coursecontent' => function ($query) {
                    $query->select('id', 'course_id', 'coursecontent_name', 'content_type','serial')
                        ->orderBy('serial', 'asc');
                }
               ])->where('school_username', $school_username)
                 ->find($id);

       
          return response()->json([
                'data' => $course
           ],200);
    }





   public function course_enroll(Request $request,$school_username)    
     {

     DB::beginTransaction();
        try {
            $validator = validator($request->all(), [
                'course_id' => 'required|exists:courses,id',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

    
            $user_auth =user();

            $check_enroll = Courseuser::where('school_username', $school_username)
                            ->where('course_id', $request->course_id)
                            ->where('user_id', $user_auth->id)
                            ->first();

            if ($check_enroll) {     
                return response()->json([
                    'message' => 'Already Enrolled in this course',
                ], 400);
            }        
        
            $model = new Courseuser();
            $model->school_username = $school_username;
            $model->course_id = $request->course_id;
            $model->user_id = $user_auth->id;
            $model->purchase_date = now();
            $model->status=1;
            $model->save();

            DB::commit();

            return response()->json([
                  'message' => 'Course Enrolled Successfully',
              ], 200);

         } catch (\Exception $e) {
              DB::rollback();
           
              return response()->json([
                  'message' => 'Failed to Add ',
                  'error' => $e->getMessage(),
              ], 500);
        }

     }



      public function my_all_course(Request $request,$school_username)    
       {
              $user_auth =user();
              $data = Courseuser::with('course')
                  ->where('school_username', $school_username)
                  ->where('user_id', $user_auth->id)
                  ->where('status', 1)
                  ->get();
    
              return response()->json([
                   'data' => $data
               ],200);

       }


         public function my_course(Request $request,$school_username, $course_id) {
        
         $user_auth =user();
           
         $query = Coursecontent::query();
         $query->with(['course:id,course_name']);
         $query->where('school_username', $school_username);
         $query->where('coursecontent_status',1);
         $query->where('course_id', $course_id);

        // Search
        if ($request->has('search')) {
             $search = $request->search;
             $query->where(function ($q) use ($search) {
                $q->where('coursecontent_name', 'like', "%$search%")
                    ->orWhere('content_type', 'like', "%$search%");
             });
         }

       
       
      

          // Filter by content_type
        if ($request->filled('content_type')) {
                $query->where('content_type', $request->content_type);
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
        $perPage = (int) $request->input('perPage', 10);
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
