<?php

namespace App\Services\StudentService;

use App\Models\Student;
use App\Models\School;
use App\Models\Enroll;
use App\Models\Finalresult;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Exception;
use Illuminate\Validation\Rule;

class StudentMigration
{
    public function handle(Request $request, $school_username)
    {
        DB::beginTransaction();
         try {

              $user_auth = user();
            
              $validator = validator($request->all(), [
                 'sessionyear_id' => 'required|integer|exists:sessionyears,id',
                 'programyear_id' => 'required|integer|exists:programyears,id',
                 'level_id' => 'required|integer|exists:levels,id',
                 'faculty_id' => 'required|integer|exists:faculties,id',
                 'department_id' => 'required|integer|exists:departments,id',
                 'section_id' => 'required|integer|exists:sections,id',  
                 'finalresult_id' => 'required|array',
                 'finalresult_id.*' => 'integer|exists:finalresults,id',
            ]);

             if($validator->fails()) {
                 return response()->json([
                       'message' => 'Validation failed',
                       'errors' => $validator->errors(),
                  ], 422);
             }

            $finalresult_ids = $request->finalresult_id;
            $enroll_group = $request->sessionyear_id."-".$request->programyear_id."-".$request->level_id
                 ."-".$request->faculty_id."-".$request->department_id."-".$request->section_id;


           foreach ($finalresult_ids as $finalresult_id) {
                $finalresult = Finalresult::where('school_username', $school_username)
                 ->with('enroll:id,student_id,roll,migration_status,user_id','enroll.student:id,english_name,bangla_name')
                 ->where('id', $finalresult_id)->first();

                    if($finalresult->enroll->migration_status == 1){
                        continue; 
                    }

                     $check_enroll = Enroll::where('school_username', $school_username)
                     ->where('student_id', $finalresult->enroll->student_id)
                     ->where('sessionyear_id', $request->sessionyear_id)->get();
                      if($check_enroll->count() > 0){
                          continue;
                        }

                    $enroll = new Enroll();
                    $enroll->student_id = $finalresult->enroll->student_id;
                    $enroll->user_id = $finalresult->enroll->user_id;
                    $enroll->school_username = $school_username;
                    $enroll->sessionyear_id = $request->sessionyear_id;
                    $enroll->programyear_id = $request->programyear_id;
                    $enroll->level_id = $request->level_id;
                    $enroll->faculty_id = $request->faculty_id;
                    $enroll->department_id = $request->department_id;
                    $enroll->section_id = $request->section_id;
                    $enroll->roll = $finalresult->class_merit_position;
                    $enroll->enroll_group = $enroll_group;
                    $enroll->enroll_status = 1;
                    $enroll->created_by = $user_auth->id;
                    $enroll->created_type = "Enroll";
                    $enroll->save();

                    $old_enroll = Enroll::find($finalresult->enroll->id);
                    $old_enroll->migration_status = 1;
                    $old_enroll->save();
             
             }

                 DB::commit();

                return response()->json([
                     'message' => 'Student migration completed successfully',
                ], 200);
          

          
         } catch (\Exception $e) {
              DB::rollback();
           
              return response()->json([
                  'message' => 'Failed to Add ',
                  'error' => $e->getMessage(),
              ], 500);
        }
    }

    private function uploadFile($file, $prefix)
    {
        $fileName = $prefix . rand() . '.' . $file->getClientOriginalExtension();
        $file->move(public_path('uploads/admin'), $fileName);
        return $fileName;
    }
 

  }
