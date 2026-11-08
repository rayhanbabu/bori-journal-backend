<?php

namespace App\Services\StudentService;

use App\Models\Student;
use App\Models\Enroll;
use App\Models\Finalresult;
use Illuminate\Http\Request;
use App\Http\Resources\StudentResource;

class MeritList
{
   
public function handle(Request $request,$school_username)  {
    
            $sessionyear_id = $request->sessionyear_id;
            $programyear_id = $request->programyear_id;
            $level_id = $request->level_id;
            $faculty_id = $request->faculty_id;
            $department_id = $request->department_id;
         
             $query = Finalresult::query();
              $query->where('school_username', $school_username)
                ->where('exam_id', $request->exam_id)
                ->with('enroll:id,student_id,roll,migration_status,user_id','enroll.student:id,english_name,bangla_name')
                ->whereHas('enroll', function ($q) use ($sessionyear_id, $programyear_id, $level_id, $faculty_id, $department_id) {
                    $q->where('sessionyear_id', $sessionyear_id)
                        ->where('programyear_id', $programyear_id)
                        ->where('level_id', $level_id)
                        ->where('faculty_id', $faculty_id)
                        ->where('department_id', $department_id);
                });

                if($request->filled('section_id')){
                    $section_id = $request->section_id;
                    $query->whereHas('enroll', function ($q) use ($section_id) {
                        $q->where('section_id', $section_id);
                    });
                }

               $results = $query->get();

                return response()->json([
                     'data' =>$results,
                ], 200);

    }
       
}
