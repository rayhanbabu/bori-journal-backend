<?php
namespace App\Http\Controllers\StudentPanel;


use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use App\Models\School;
use App\Models\Student;
use App\Models\Employee;
use App\Models\Section;
use App\Models\Balance;
use App\Models\Mark;
use App\Models\Enroll;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Attendance;
use App\Models\Finalresult;
use App\Models\Classroom;
use Illuminate\Support\Facades\DB;



class StudentDashboardController extends Controller
{

  public function student_dashboard(Request $request,$school_username)
    {
           $student_id = user()->student->id;
            $enroll = Enroll::with([
                  'sessionyear:id,sessionyear_name',
                  'programyear:id,programyear_name',
                  'level:id,level_name,level_category',
                  'faculty:id,faculty_name',
                  'department:id,department_name',
                  'section:id,section_name',
              ])
              ->where('school_username', $school_username)
              ->where('student_id', $student_id)
              ->where('runing_enroll_status', 1)
              ->orderBy('id', 'desc')
              ->first();

           return response()->json([
                'status' => 'success',
                'enroll' => $enroll,
                'user' =>user(),
           ],200);
    }



    public function student_invoice(Request $request,$school_username)
    {
           $student_id = user()->student->id;

          $query = Invoice::query();  
          $query->where('school_username', $school_username);
          $query->with([
             'student','feetype:id,feetype_name', 
             'enroll.sessionyear:id,sessionyear_name',
             'enroll.programyear:id,programyear_name',
             'enroll.level:id,level_name',
             'enroll.faculty:id,faculty_name',
             'enroll.department:id,department_name',
             'enroll.section:id,section_name',
        ]);
     

           $query->whereHas('enroll', function ($q) use ($request,$student_id) {       
                      $q->where('student_id', $student_id);
            });

          if ($request->filled('viewById')) {
                $query->where('id', $request->viewById);
          }

          if ($request->filled('payment_status')) {
               $query->where('payment_status', $request->payment_status);
          }

          if($request->filled('search')) {
               $search = $request->search;
               $query->where(function ($q) use ($search) {
                 $q->where('amount', 'like', "%$search%")
                      ->orWhere('desc', 'like', "%$search%");
                 });
            }
  
        $sortField = $request->get('sortField', 'id');
        $sortDirection = $request->get('sortDirection', 'desc');
        $query->orderBy($sortField, $sortDirection);

        $perPage = (int) $request->input('perPage', 10);
        $page = (int) $request->input('page', 1);

        $result = $query->paginate($perPage, ['*'], 'page', $page);

           return response()->json([
            'data' =>$result->items(),
            'total' => $result->total(),
            'per_page' => $result->perPage(),
            'current_page' => $result->currentPage(),
            'last_page' => $result->lastPage(),
           
           ],200);
    }




     public function student_payment_history(Request $request,$school_username)
     {
          $student_id = user()->student->id;

          $query = Payment::query();  
          $query->where('school_username', $school_username);
          $query->with('invoices');
          $query->with(['enroll',
              'enroll.sessionyear:id,sessionyear_name',
              'enroll.programyear:id,programyear_name',
              'enroll.level:id,level_name',
              'enroll.faculty:id,faculty_name',
              'enroll.department:id,department_name',
              'enroll.section:id,section_name',
          ]);
     

           $query->whereHas('enroll', function ($q) use ($request,$student_id) {       
                      $q->where('student_id', $student_id);
            });

          if ($request->has('viewById')) {
                $query->where('id', $request->viewById);
          }


          if($request->has('search')) {
               $search = $request->search;
               $query->where(function ($q) use ($search) {
                 $q->where('amount', 'like', "%$search%")
                      ->orWhere('desc', 'like', "%$search%");
                 });
            }
  
        $sortField = $request->get('sortField', 'id');
        $sortDirection = $request->get('sortDirection', 'desc');
        $query->orderBy($sortField, $sortDirection);

        $perPage = (int) $request->input('perPage', 10);
        $page = (int) $request->input('page', 1);

        $result = $query->paginate($perPage, ['*'], 'page', $page);

           return response()->json([
                    'data' =>$result->items(),
                   'total' => $result->total(),
                    'per_page' => $result->perPage(),
                    'current_page' => $result->currentPage(),
                    'last_page' => $result->lastPage(),
           ],200);
    }



     public function student_attendance(Request $request,$school_username)
    {
            $student_id = user()->student->id;
        $query = Attendance::query();
        $query->with('classdate','enroll');
        $query->select('attendances.*')->with('classdate.subject');
        $query->where('school_username', $school_username);


        $query->whereHas('enroll', function ($q) use ($student_id) {
            $q->where('student_id', $student_id);
        });

       
       $perPage = (int) $request->input('perPage', 10);
       $page = (int) $request->input('page', 1);

              $sortField = $request->get('sortField', 'id');
             $sortDirection = $request->get('sortDirection', 'desc');
             $query->orderBy($sortField, $sortDirection);

           $result = $query->paginate($perPage, ['*'], 'page', $page);

           return response()->json([
               'data' =>$result->items(),
               'total' => $result->total(),
               'per_page' => $result->perPage(),
               'current_page' => $result->currentPage(),
               'last_page' => $result->lastPage(),
           ],200);

    }  



     public function student_result_publish_list(Request $request,$school_username)
      {
            
             $student_id = user()->student->id; 

              

             $mark = Finalresult::query();
             $mark->join('enrolls','finalresults.enroll_id','=','enrolls.id')
                ->where('finalresults.school_username', $school_username)
                ->where('finalresults.result_publish_status', 1)
                ->where('student_id', $student_id);
             $mark->join('sessionyears', 'enrolls.sessionyear_id', '=', 'sessionyears.id')
             ->join('programyears', 'enrolls.programyear_id', '=', 'programyears.id')
             ->join('levels', 'enrolls.level_id', '=', 'levels.id')
             ->join('faculties', 'enrolls.faculty_id', '=', 'faculties.id')
             ->join('departments', 'enrolls.department_id', '=', 'departments.id')
             ->join('sections', 'enrolls.section_id', '=', 'sections.id');
             $mark->with('exam:id,exam_name');
      
             $sortField = $request->get('sortField', 'finalresults.id'); 
             $sortDirection = $request->get('sortDirection', 'desc');

          
             $mark->orderBy($sortField, $sortDirection);
             $result_list = $mark->get();

           return response()->json([
               'status' => 'success',
               'result_list' => $result_list,
               'student_id' => $student_id,
           ],200);

      }



       public function student_class_room(Request $request,$school_username)
    {
        $student_id = user()->student->id;

         $enroll = Enroll::where('school_username', $school_username)
              ->where('student_id', $student_id)
              ->where('runing_enroll_status', 1)
              ->orderBy('id', 'desc')
              ->first();

           if(!$enroll) {
                  return response()->json([
                      'status' => 'error',
                      'message' => 'No active enrollment found for the student.',
                  ], 400);
            }

         $query = Classroom::query();
         $query->with(['subject:id,subject_name,subject_code',
              'sessionyear:id,sessionyear_name',
              'programyear:id,programyear_name',
              'level:id,level_name,level_category',
              'faculty:id,faculty_name',
              'department:id,department_name',
               'section:id,section_name',
              'creator:id,name',
              'updater:id,name']);
        $query->where('school_username', $school_username);
        $query->where('sessionyear_id', $enroll->sessionyear_id)
              ->where('programyear_id', $enroll->programyear_id)
              ->where('level_id', $enroll->level_id)
              ->where('faculty_id', $enroll->faculty_id)
              ->where('department_id', $enroll->department_id)
              ->where('section_id', $enroll->section_id);

      $filters = [
           'viewById' => 'id',
           'subject_id',
           'category_type',
           'content_type',
        ];

      foreach ($filters as $requestKey => $dbColumn) {
         if (is_int($requestKey)) $requestKey = $dbColumn;
         if ($request->filled($requestKey)) {
             $query->where($dbColumn, $request->$requestKey);
          }
       }
   
      if($request->has('search')) {
          $search = $request->search;
          $query->where(function ($q) use ($search) {
               $q->where('title', 'like', "%$search%")
                  ->orWhere('description', 'like', "%$search%");
              });
         }

       if($request->has('status')) {
           $query->where('status', $request->status);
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