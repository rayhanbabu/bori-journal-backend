<?php
namespace App\Services\StudentService;

use App\Models\Student;
use App\Models\User;
use App\Models\Enroll;
use App\Models\User_role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class EnrollGroupWiseDelete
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
            ]);

            if($validator->fails()) {
                return response()->json([
                     'message' => 'Validation failed',
                     'errors' => $validator->errors(),
                 ], 422);
             }


            $enrolls = Enroll::where('school_username', $school_username)
                ->where('sessionyear_id', $request->sessionyear_id)
                ->where('programyear_id', $request->programyear_id)
                ->where('level_id', $request->level_id)
                ->where('faculty_id', $request->faculty_id)
                ->where('department_id', $request->department_id)
                ->where('section_id', $request->section_id)
                ->get();

            $deletedEnrollments = 0;
            foreach ($enrolls as $enroll) {
                $enroll->delete();
                $deletedEnrollments++;
            }
    
            DB::commit();
            return response()->json([
                'message'                => 'student and related data deleted successfully.',
                'total_enrollments_deleted' => $deletedEnrollments,
            ], 200);
    
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Failed to delete agent',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }
    





}
