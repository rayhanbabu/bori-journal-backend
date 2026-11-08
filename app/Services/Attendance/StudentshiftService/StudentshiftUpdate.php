<?php

namespace App\Services\Attendance\StudentshiftService;

use App\Models\Studentshift;
use Illuminate\Support\Facades\DB;

class StudentshiftUpdate
{
    public function handle($request, $school_username, $id)
    {
        DB::beginTransaction();

        try {
            $user_auth = user();
            $Studentshift = Studentshift::where('school_username', $school_username)->findOrFail($id);

            $validator = validator($request->all(), [
                'shift_id' => 'required|integer|exists:shifts,id',
                'sessionyear_id' => 'required|integer|exists:sessionyears,id',
                'programyear_id' => 'required|integer|exists:programyears,id',
                'level_id' => 'required|integer|exists:levels,id',
                'faculty_id' => 'required|integer|exists:faculties,id',
                'department_id' => 'required|integer|exists:departments,id',
                'section_id' => 'required|integer|exists:sections,id',
                'attendance_default_status' => 'required|in:Present,Absent',
                'effective_from_date' => 'required|date',
                'effective_to_date' => 'nullable|date|after_or_equal:effective_from_date',
                'studentshift_status' => 'nullable|boolean',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $exists = Studentshift::where([
                ['school_username', $school_username],
                ['shift_id', $request->shift_id],
                ['sessionyear_id', $request->sessionyear_id],
                ['programyear_id', $request->programyear_id],
                ['level_id', $request->level_id],
                ['faculty_id', $request->faculty_id],
                ['department_id', $request->department_id],
                ['section_id', $request->section_id],
            ])->where('id', '!=', $id)->exists();

            if ($exists) {
                return response()->json([
                    'message' => 'Studentshift already exists for this group',
                ], 422);
            }

            $Studentshift->shift_id = $request->shift_id;
            $Studentshift->sessionyear_id = $request->sessionyear_id;
            $Studentshift->programyear_id = $request->programyear_id;
            $Studentshift->level_id = $request->level_id;
            $Studentshift->faculty_id = $request->faculty_id;
            $Studentshift->department_id = $request->department_id;
            $Studentshift->section_id = $request->section_id;
            $Studentshift->attendance_default_status = $request->attendance_default_status;
            $Studentshift->effective_from_date = $request->effective_from_date;
            $Studentshift->effective_to_date = $request->effective_to_date;
            $Studentshift->studentshift_status = $request->studentshift_status ?? $Studentshift->studentshift_status;
            $Studentshift->updated_by = $user_auth->id;
            $Studentshift->save();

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
