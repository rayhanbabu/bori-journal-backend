<?php
namespace App\Services\MarkService;

use App\Models\Mark;
use App\Models\Classdate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use App\Models\Finalresult;
use App\Models\Markinfo;

class ResultPublish
{
    public function handle(Request $request, $school_username)
    {
    
       DB::beginTransaction();
        try {

            $validator = validator($request->all(), [
                'sessionyear_id' => 'required|integer|exists:sessionyears,id',
                'programyear_id' => 'required|integer|exists:programyears,id',
                'level_id' => 'required|integer|exists:levels,id',
                'faculty_id' => 'required|integer|exists:faculties,id',
                'department_id' => 'required|integer|exists:departments,id',
                'section_id' => 'required|integer|exists:sections,id',  
                'exam_id' => 'required|integer|exists:exams,id',
                'result_publish_status' => 'required|boolean',
            ]);

    
            if ($validator->fails()) {
                return response()->json([
                     'message' => 'Validation failed',
                     'errors' => $validator->errors(),
                ], 422);
            }

            $sessionyear_id = $request->sessionyear_id;
            $programyear_id = $request->programyear_id;
            $level_id       = $request->level_id;
            $faculty_id     = $request->faculty_id;
            $department_id     = $request->department_id;
            $section_id     = $request->section_id;
            $exam_id        = $request->exam_id;
            $result_publish_status = $request->result_publish_status;
            $user_auth = user();

            $finalresult = Finalresult::with('enroll')->where('school_username', $school_username)
                  ->whereHas('enroll', function ($query) use ($sessionyear_id, $programyear_id, $level_id, $faculty_id, $department_id, $section_id) {
                    $query->where('sessionyear_id', $sessionyear_id)
                          ->where('programyear_id', $programyear_id)
                          ->where('level_id', $level_id)
                          ->where('faculty_id', $faculty_id)
                          ->where('department_id', $department_id)
                          ->where('section_id', $section_id);
                  })
                  ->where('exam_id', $exam_id)
                 ->update(['result_publish_status' => $result_publish_status]);

        DB::commit();
        return response()->json([
            'message' => 'Final Submitted Status successfully',
        
        ], 200);

     } catch (\Exception $e) {
        DB::rollBack();
        return response()->json([
            'message' => 'Failed to Submit agent',
            'error'   => $e->getMessage(),
        ], 500);
     }

  }

   

   }
