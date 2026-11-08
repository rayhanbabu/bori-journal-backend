<?php

namespace App\Services\Attendance\StudentAttendanceService;

use App\Models\Enroll;
use App\Models\Studentattendance;
use App\Models\Studentshift;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AttendanceCreate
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
                'status' => 'required|in:Present,Absent,Leave,Holiday,Weekend',
                'remarks' => 'nullable|string|max:255',
            ]);

            if ($validator->fails()) {
                DB::rollBack();
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $attendanceDate = date('Y-m-d', strtotime($request->attendance_date));

            $exists = Studentattendance::query()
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
                })
                ->exists();

            if ($exists) {
                DB::rollBack();
                return response()->json([
                    'message' => 'Attendance already exists for this academic group on the selected date',
                ], 422);
            }

            $studentShift = Studentshift::query()
                ->with('shift:id,start_time,end_time')
                ->where('school_username', $schoolUsername)
                ->where('sessionyear_id', $request->sessionyear_id)
                ->where('programyear_id', $request->programyear_id)
                ->where('level_id', $request->level_id)
                ->where('faculty_id', $request->faculty_id)
                ->where('department_id', $request->department_id)
                ->where('section_id', $request->section_id)
                ->where('studentshift_status', 1)
                ->where(function ($query) use ($attendanceDate) {
                    $query->whereNull('effective_from_date')
                        ->orWhereDate('effective_from_date', '<=', $attendanceDate);
                })
                ->where(function ($query) use ($attendanceDate) {
                    $query->whereNull('effective_to_date')
                        ->orWhereDate('effective_to_date', '>=', $attendanceDate);
                })
                ->first();

            if (!$studentShift) {
                DB::rollBack();
                return response()->json([
                    'message' => 'Student shift not found for this academic group',
                ], 404);
            }

            $enrolls = Enroll::query()
                ->where('school_username', $schoolUsername)
                ->where('sessionyear_id', $request->sessionyear_id)
                ->where('programyear_id', $request->programyear_id)
                ->where('level_id', $request->level_id)
                ->where('faculty_id', $request->faculty_id)
                ->where('department_id', $request->department_id)
                ->where('section_id', $request->section_id)
                ->where('enroll_status', 1)
                ->get(['id', 'user_id']);

            if ($enrolls->isEmpty()) {
                DB::rollBack();
                return response()->json([
                    'message' => 'No enrolled students found for this academic group',
                ], 404);
            }

            $now = now();
            $rows = [];

            foreach ($enrolls as $enroll) {
                $rows[] = [
                    'school_username' => $schoolUsername,
                    'user_id' => $enroll->user_id,
                    'employee_id' => null,
                    'enroll_id' => $enroll->id,
                    'attendance_date' => $attendanceDate,
                    'shift_id' => $studentShift->shift_id,
                    'shiftgroup_id' => null,
                    'shift_start_time' => $studentShift->shift->start_time ?? null,
                    'shift_end_time' => $studentShift->shift->end_time ?? null,
                    'user_type' => 'Student',
                    'first_in' => null,
                    'last_out' => null,
                    'working_minutes' => 0,
                    'break_minutes' => 0,
                    'late_minutes' => 0,
                    'early_exit_minutes' => 0,
                    'overtime_minutes' => 0,
                    'total_punch' => 0,
                    'status' => $request->status,
                    'remarks' => $request->remarks,
                    'final_submit_status' => 0,
                    'sms_status' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            DB::table('studentattendances')->insert($rows);

            DB::commit();

            return response()->json([
                'message' => 'Attendance created successfully',
                'created' => count($rows),
                'attendance_date' => $attendanceDate,
                'status' => $request->status,
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Failed to create attendance',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
