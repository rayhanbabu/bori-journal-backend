<?php

namespace App\Services\Setting\MarkprocessService;

use App\Models\Markprocess;
use Illuminate\Support\Facades\DB;

class MarkprocessUpdate
{
    public function handle($request, $school_username, $id)
    {
        DB::beginTransaction();

        try {
            $user_auth = user();
            $Markprocess = Markprocess::where('school_username', $school_username)->findOrFail($id);

            $validator = validator($request->all(), [
                'programyear_id' => 'required|integer|exists:programyears,id',
                'level_id' => 'required|integer|exists:levels,id',
                'faculty_id' => 'required|integer|exists:faculties,id',
                'department_id' => 'required|integer|exists:departments,id',
                'mark_convert_status' => 'nullable|boolean',
                'mark_convert_percent' => 'nullable|integer|min:0|max:100',
                'teacher_submit_status' => 'required|boolean',
                'teacher_resubmit_time_interval' => 'nullable|integer|min:0',
                'is_full_submit_marksheet_show' => 'nullable|boolean',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $exists = Markprocess::where([
                ['school_username', $school_username],
                ['programyear_id', $request->programyear_id],
                ['level_id', $request->level_id],
                ['faculty_id', $request->faculty_id],
                ['department_id', $request->department_id],
            ])->where('id', '!=', $id)->exists();

            if ($exists) {
                return response()->json([
                    'message' => 'Markprocess already exists for this group',
                ], 422);
            }

            $Markprocess->programyear_id = $request->programyear_id;
            $Markprocess->level_id = $request->level_id;
            $Markprocess->faculty_id = $request->faculty_id;
            $Markprocess->department_id = $request->department_id;
            $Markprocess->mark_convert_status = $request->mark_convert_status;
            $Markprocess->mark_convert_percent = $request->mark_convert_percent;
            $Markprocess->teacher_submit_status = $request->teacher_submit_status;
            $Markprocess->teacher_resubmit_time_interval = $request->teacher_resubmit_time_interval;
            $Markprocess->is_full_submit_marksheet_show = $request->is_full_submit_marksheet_show;
            $Markprocess->updated_by = $user_auth->id;
            $Markprocess->save();

            DB::commit();

            return response()->json([
                'message' => 'Data updated successfully',
            ], 200);
        } catch (\Exception $e) {
            DB::rollback();

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
