<?php

namespace App\Services\Attendance\StudentAttendanceService;

use App\Models\Studentattendance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AttendanceDelete
{
    public function handle(Request $request, $schoolUsername)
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
                'attendance_date' => 'required|date',
            ]);

            if ($validator->fails()) {
                DB::rollBack();
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $attendanceDate = date('Y-m-d', strtotime($request->attendance_date));

            $attendanceQuery = Studentattendance::query()
                ->where('school_username', $schoolUsername)
                ->whereDate('attendance_date', $attendanceDate)
                ->where('user_type', 'Student')
                ->whereHas('enroll', function ($query) use ($request) {
                    $query->where('sessionyear_id', $request->sessionyear_id)
                        ->where('programyear_id', $request->programyear_id)
                        ->where('level_id', $request->level_id)
                        ->where('faculty_id', $request->faculty_id)
                        ->where('department_id', $request->department_id)
                        ->where('section_id', $request->section_id);
                });

            $attendances = (clone $attendanceQuery)->get(['id', 'final_submit_status']);

            if ($attendances->isEmpty()) {
                DB::rollBack();
                return response()->json([
                    'message' => 'No attendance records found for this academic group on the selected date',
                ], 404);
            }

            if ($attendances->contains(fn ($row) => (int) $row->final_submit_status !== 0)) {
                DB::rollBack();
                return response()->json([
                    'message' => 'Cannot delete attendance after final submission',
                ], 403);
            }

            $deleted = $attendanceQuery
                ->where('final_submit_status', 0)
                ->delete();

            DB::commit();

            return response()->json([
                'message' => 'Attendance deleted successfully',
                'deleted' => $deleted,
                'attendance_date' => $attendanceDate,
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Failed to delete attendance',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
