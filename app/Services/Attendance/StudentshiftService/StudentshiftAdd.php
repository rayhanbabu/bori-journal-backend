<?php

namespace App\Services\Attendance\StudentshiftService;

use App\Models\Studentshift;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentshiftAdd
{
    public function handle(Request $request, $school_username)
    {
        DB::beginTransaction();

        try {
            $user_auth = user();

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
            ])->exists();

            if ($exists) {
                return response()->json([
                    'message' => 'Studentshift already exists for this group',
                ], 422);
            }

            $Studentshift = new Studentshift();
            $Studentshift->school_username = $school_username;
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
            $Studentshift->studentshift_status = $request->studentshift_status ?? true;
            $Studentshift->created_by = $user_auth->id;
            $Studentshift->save();

            DB::commit();

            return response()->json([
                'message' => 'Data added successfully',
            ], 200);
        } catch (\Exception $e) {
            DB::rollback();

            return response()->json([
                'message' => 'Failed to Add ',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
