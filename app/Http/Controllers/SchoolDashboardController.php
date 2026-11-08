<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\School;
use App\Models\Student;
use App\Models\Employee;
use App\Models\Section;
use App\Models\Balance;
use App\Models\Mark;
use App\Models\Enroll;
use App\Models\Finalresult;
use Illuminate\Support\Facades\DB;



class SchoolDashboardController extends Controller
{

  public function school_dashboard(Request $request,$school_username)

    {
        
       if($request->sessionyear_id){
          $student= Enroll::where('school_username', $school_username)->where('sessionyear_id', $request->sessionyear_id)->count();
       } else {
          $student= Enroll::where('school_username', $school_username)->count();
       }

          $employee= Employee::where('school_username', $school_username)->count();
          $section= Section::where('school_username', $school_username)->count();
          $latestBalance = Balance::where('school_username', $school_username)->where('status', 1)
           ->orderBy('updated_at', 'desc')
           ->first();

 
         

              
                //Enrollment List 
               $query = Enroll::query();
               $query->join('students','enrolls.student_id','=','students.id');
               $query->where('enrolls.school_username', $school_username);
               $query->with([
                  'sessionyear:id,sessionyear_name',
                  'programyear:id,programyear_name',
                  'level:id,level_name,level_category',
                  'faculty:id,faculty_name',
                  'department:id,department_name',
                  'section:id,section_name',
               ]);
            
               $query->select(
                    'enrolls.enroll_group',
                    DB::raw('COUNT(enrolls.id) as total_student'),
                    DB::raw('MAX(enrolls.runing_enroll_status) as runing_enroll_status'),
                    DB::raw('SUM(CASE WHEN students.gender = "Male" THEN 1 ELSE 0 END) as total_male'),
                    DB::raw('SUM(CASE WHEN students.gender = "Female" THEN 1 ELSE 0 END) as total_female'),
                    DB::raw('MAX(enrolls.sessionyear_id) as sessionyear_id'),
                    DB::raw('MAX(enrolls.programyear_id) as programyear_id'),
                    DB::raw('MAX(enrolls.level_id) as level_id'),
                    DB::raw('MAX(enrolls.faculty_id) as faculty_id'),
                    DB::raw('MAX(enrolls.department_id) as department_id'),
                    DB::raw('MAX(enrolls.section_id) as section_id'),
                )->groupBy('enrolls.enroll_group'); // Important: include any selected non-aggregates here

               if ($request->filled('sessionyear_id')) {
                   $query->where('enrolls.sessionyear_id', $request->sessionyear_id);
               }
              
                $sortField = $request->get('sortField', 'enrolls.enroll_group'); // sortField should match the alias or actual column name in select
                $sortDirection = $request->get('sortDirection', 'asc');
                $query->orderBy($sortField, $sortDirection);

                $enroll_list = $query->get();



             //Mark List
              $mark = Finalresult::query();
              $mark->join('enrolls','finalresults.enroll_id','=','enrolls.id')
                    ->where('finalresults.school_username', $school_username);
               $mark->with('exam:id,exam_name');
             $mark->join('sessionyears', 'enrolls.sessionyear_id', '=', 'sessionyears.id')
             ->join('programyears', 'enrolls.programyear_id', '=', 'programyears.id')
             ->join('levels', 'enrolls.level_id', '=', 'levels.id')
             ->join('faculties', 'enrolls.faculty_id', '=', 'faculties.id')
             ->join('departments', 'enrolls.department_id', '=', 'departments.id')
             ->join('sections', 'enrolls.section_id', '=', 'sections.id');
                $mark->select(
                     'enrolls.enroll_group',
                     'finalresults.exam_id',
                     DB::raw('COUNT(finalresults.id) as total_row'),
                     DB::raw('MAX(finalresults.result_publish_status) as result_publish_status'),
                     DB::raw('MAX(enrolls.sessionyear_id) as sessionyear_id'),
                     DB::raw('MAX(enrolls.programyear_id) as programyear_id'),
                     DB::raw('MAX(enrolls.level_id) as level_id'),
                     DB::raw('MAX(enrolls.faculty_id) as faculty_id'),
                     DB::raw('MAX(enrolls.department_id) as department_id'),
                     DB::raw('MAX(enrolls.section_id) as section_id'),
                     DB::raw('MAX(sessionyears.sessionyear_name) as sessionyear_name'),
                     DB::raw('MAX(programyears.programyear_name) as programyear_name'),
                     DB::raw('MAX(levels.level_name) as level_name'),
                     DB::raw('MAX(faculties.faculty_name) as faculty_name'),
                     DB::raw('MAX(departments.department_name) as department_name'),
                     DB::raw('MAX(sections.section_name) as section_name'),
                 )->groupBy('enrolls.enroll_group','finalresults.exam_id'); // Important: include any selected non-aggregates here


                $sortField = $request->get('sortField', 'sessionyear_id'); // sortField should match the alias or actual column name in select
                $sortDirection = $request->get('sortDirection', 'desc');

                if($request->filled('sessionyear_id')){
                    $mark->where('enrolls.sessionyear_id', $request->sessionyear_id);
                }

                $mark->orderBy($sortField, $sortDirection);
                $result_list = $mark->get();

                $school_username=School::where('school_username', $school_username)->first();

                if(!$school_username){
                   return response()->json([
                              'status'  => 'error',
                              'message' => 'Forbidden: You are not authorized to perform this action. Please logout and login again.',
                         ], 403);
                }

                return response()->json([
                  'student' => $student,
                  'employee' => $employee,
                  'section' => $section,
                  'latestBalance'=> $latestBalance,
                  'enroll_list'=>$enroll_list,
                  'result_list'=>$result_list,
              ]);
    }






}