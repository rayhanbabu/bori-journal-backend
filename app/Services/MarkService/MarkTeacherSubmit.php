<?php

namespace App\Services\MarkService;

use App\Models\Mark;
use App\Models\Markprocess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class MarkTeacherSubmit
{
    public function handle(Request $request, $school_username)
    {
        DB::beginTransaction();
        $user_auth = user();
        try {
            $validator = validator($request->all(), [
                'sessionyear_id' => 'required|integer|exists:sessionyears,id',
                'programyear_id' => 'required|integer|exists:programyears,id',
                'level_id' => 'required|integer|exists:levels,id',
                'faculty_id' => 'required|integer|exists:faculties,id',
                'department_id' => 'required|integer|exists:departments,id',
                'section_id' => 'required|integer|exists:sections,id',
                'exam_id' => 'required|integer|exists:exams,id',
                'subject_id' => 'required|integer|exists:subjects,id',
                'teacher_submit_status' => 'required|integer|in:0,1',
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
            $subject_id = $request->subject_id;

            $markprocess = Markprocess::where('school_username', $school_username)
                ->where('programyear_id', $programyear_id)
                ->where('level_id', $level_id)
                ->where('faculty_id', $faculty_id)
                ->where('department_id', $department_id)
                ->first();

            if (!$markprocess || $markprocess->teacher_submit_status != 1) {
                return response()->json([
                    'message' => 'Teacher submit is not enabled for this department/Class',
                ], 400);
            }

            $marks = Mark::where('school_username', $school_username)
                ->where('exam_id', $exam_id)
                ->where('subject_id', $subject_id)
                ->whereHas('enroll', function ($q) use ($sessionyear_id, $programyear_id, $level_id, $faculty_id, $department_id, $section_id) {
                    $q->where('sessionyear_id', $sessionyear_id)
                        ->where('programyear_id', $programyear_id)
                        ->where('level_id', $level_id)
                        ->where('faculty_id', $faculty_id)
                        ->where('department_id', $department_id)
                        ->where('section_id', $section_id)
                        ->where('enroll_status', 1);
                })
                ->get();

            if ($marks->isEmpty()) {
                return response()->json([
                    'message' => 'No marks found for this class and subject',
                ], 400);
            }

            if ($marks->contains(fn ($mark) => $mark->final_submit_status > 0)) {
                return response()->json([
                    'message' => 'Final submission is already done. Teacher cannot submit or re-submit marks.',
                ], 400);
            }

            $alreadySubmitted = $marks->contains(fn ($mark) => $mark->teacher_submit_status == 1);

            if ($alreadySubmitted && !is_null($markprocess->teacher_resubmit_time_interval)) {
                $intervalMinutes = (int) $markprocess->teacher_resubmit_time_interval;
                $submittedAt = $marks
                    ->filter(fn ($mark) => $mark->teacher_submited_at)
                    ->min('teacher_submited_at');

                if (!$submittedAt || $intervalMinutes <= 0) {
                    return response()->json([
                        'message' => 'Teacher resubmit time is over. You cannot re-submit marks.',
                    ], 400);
                }

                $deadline = Carbon::parse($submittedAt)->addMinutes($intervalMinutes);

                if (now()->greaterThan($deadline)) {
                    return response()->json([
                        'message' => 'Teacher resubmit time is over. You cannot re-submit marks.',
                    ], 400);
                }
            }

            foreach ($marks as $mark) {
                 $mark->teacher_submit_status = $request->teacher_submit_status;
                 $mark->teacher_submited_by = $user_auth->id;
                 $mark->teacher_submited_at = now();
            
                $mark->save();
            }

            DB::commit();

            return response()->json([
                'message' => 'Teacher marks submitted successfully',
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Failed to submit teacher marks',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
