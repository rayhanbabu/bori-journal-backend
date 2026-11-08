<?php
namespace App\Services\StudentService;

use App\Models\Mark;
use App\Services\MarkService\MarkSubmit;
use Illuminate\Support\Facades\DB;

class OneSubjectOneStudentDelete
{
    public function handle($request, $school_username)
    {
        DB::beginTransaction();
    
        try {
            // Validation rules
            $rules = [
                'student_id' => 'required|integer|exists:students,id', 
                'mark_id' => 'required|exists:marks,id',
            ];
    
            // Validate request
            $validator = validator($request->all(), $rules);
            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors'  => $validator->errors(),
                ], 422);
            }
    
               $mark = Mark::with('enroll')
                ->where('school_username', $school_username)
                ->where('id', $request->mark_id)
                ->whereHas('enroll', function ($q) use ($request) {
                    $q->where('student_id', $request->student_id);
                })->first();

            if (!$mark || !$mark->enroll) {
                return response()->json([
                    'message' => 'No matching marks found.'
                ], 404);
            }

            $enroll = $mark->enroll;
            $exam_id = $mark->exam_id;
            $subject_id = $mark->subject_id;

            $mark->delete();
            DB::commit();

            $request->merge([
                'final_submit_status' => 1,
                'update_type' => 'SubjectDelete',
                'sessionyear_id' => $enroll->sessionyear_id,
                'programyear_id' => $enroll->programyear_id,
                'level_id' => $enroll->level_id,
                'faculty_id' => $enroll->faculty_id,
                'department_id' => $enroll->department_id,
                'section_id' => $enroll->section_id,
                'exam_id' => $exam_id,
                'subject_id' => $subject_id,
            ]);

            $submitResponse = app(MarkSubmit::class)->handle($request, $school_username);
            if ($submitResponse->getStatusCode() !== 200) {
                return $submitResponse;
            }

            return response()->json([
                'message' => 'Marks deleted successfully.'
            ]);
    
        } catch (\Exception $e) {
            DB::rollBack();
    
            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to delete marks',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }
    
    
    /**
     * Create a Mark record for a student and subject.
     */
   
    
  

}
