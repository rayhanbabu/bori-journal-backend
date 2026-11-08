<?php
namespace App\Services\StudentService;

use App\Models\Mark;
use Illuminate\Support\Facades\DB;

class StudentCombinedResultStatus
{
    public function handle($request, $school_username)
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
                'student_id' => 'required|integer|exists:students,id',
                'combined_result_status' => 'required|boolean',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $sessionyear_id = $request->sessionyear_id;
            $programyear_id = $request->programyear_id;
            $level_id = $request->level_id;
            $faculty_id = $request->faculty_id;
            $department_id = $request->department_id;
            $section_id = $request->section_id;
            $exam_id = $request->exam_id;
            $student_id = $request->student_id;
            $combined_result_status = $request->boolean('combined_result_status') ? 1 : 0;
            $user_auth = user();

            $updated = Mark::where('school_username', $school_username)
                ->where('exam_id', $exam_id)
                ->whereHas('enroll', function ($query) use ($sessionyear_id, $programyear_id, $level_id, $faculty_id, $department_id, $section_id, $student_id) {
                    $query->where('sessionyear_id', $sessionyear_id)
                        ->where('programyear_id', $programyear_id)
                        ->where('level_id', $level_id)
                        ->where('faculty_id', $faculty_id)
                        ->where('department_id', $department_id)
                        ->where('section_id', $section_id)
                        ->where('student_id', $student_id);
                })
                ->update([
                    'combined_result_status' => $combined_result_status,
                    'updated_by' => $user_auth?->id,
                ]);

            DB::commit();

            return response()->json([
                'message' => 'Combined result status updated successfully',
                'combined_result_status' => $combined_result_status,
                'updated' => $updated,
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Failed to update combined result status',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
