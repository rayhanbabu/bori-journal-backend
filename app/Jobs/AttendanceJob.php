<?php

namespace App\Jobs;

use App\Models\Employeeroster;
use App\Models\Enroll;
use App\Models\Holiday;
use App\Models\Studentattendance;
use App\Models\Studentshift;
use App\Models\Weekend;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AttendanceJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $schoolUsername;
    public $studentShiftId;
    public $attendanceDate;

    public $tries = 3;
    public $backoff = 10;

    public function __construct($schoolUsername, $studentShiftId, $attendanceDate)
    {
        $this->schoolUsername = $schoolUsername;
        $this->studentShiftId = $studentShiftId;
        $this->attendanceDate = $attendanceDate;
        $this->afterCommit();
    }

    public function handle()
    {
        if ($this->studentShiftId === null) {
            $this->handleEmployeeAttendance();
            return;
        }

        $studentShift = Studentshift::with('shift:id,start_time,end_time')->find($this->studentShiftId);

        if (!$studentShift) {
            return;
        }

        $enrolls = Enroll::query()
            ->where('school_username', $this->schoolUsername)
            ->where('sessionyear_id', $studentShift->sessionyear_id)
            ->where('programyear_id', $studentShift->programyear_id)
            ->where('level_id', $studentShift->level_id)
            ->where('faculty_id', $studentShift->faculty_id)
            ->where('department_id', $studentShift->department_id)
            ->where('section_id', $studentShift->section_id)
            ->where('enroll_status', 1)
            ->get(['id', 'user_id']);

        if ($enrolls->isEmpty()) {
            return;
        }

        $status = $this->resolveAttendanceStatus($studentShift,'Student');
        $rows = [];
        $now = now();

        foreach ($enrolls as $enroll) {
            $exists = Studentattendance::query()
                ->where('school_username', $this->schoolUsername)
                ->where('user_id', $enroll->user_id)
                ->where('attendance_date', $this->attendanceDate)
                ->exists();

            if ($exists) {
                continue;
            }

           
            $rows[] = [
                'school_username' => $this->schoolUsername,
                'user_id' => $enroll->user_id,
                'employee_id' => null,
                'enroll_id' => $enroll->id,
                'attendance_date' => $this->attendanceDate,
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
                'status' => $status,
                'remarks' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if (!empty($rows)) {
            DB::table('studentattendances')->insert($rows);
        }

        Log::info('Student attendance generated for school: ' . $this->schoolUsername);
    }

    protected function handleEmployeeAttendance(): void
    {
        $employeeRosters = Employeeroster::query()
            ->with([
                'shift:id,start_time,end_time',
                'employee:id,user_id',
                'employee.user:id,status',
            ])
            ->where('school_username', $this->schoolUsername)
            ->whereDate('date', $this->attendanceDate)
            ->whereNotNull('shiftgroup_id')
            ->whereHas('employee.user', function ($query) {
                $query->where('status', 1);
            })
            ->get();

        if ($employeeRosters->isEmpty()) {
            return;
        }

        $rows = [];
        $now = now();

        foreach ($employeeRosters as $employeeRoster) {
            $userId = $employeeRoster->employee?->user_id;

            if (!$userId) {
                continue;
            }

            $exists = Studentattendance::query()
                ->where('school_username', $this->schoolUsername)
                ->where('user_id', $userId)
                ->where('attendance_date', $this->attendanceDate)
                ->exists();

            if ($exists) {
                continue;
            }

            $status = $this->resolveEmployeeAttendanceStatus($employeeRoster);

            $rows[] = [
                'school_username' => $this->schoolUsername,
                'user_id' => $userId,
                'employee_id' => $employeeRoster->employee_id,
                'enroll_id' => null,
                'attendance_date' => $this->attendanceDate,
                'shift_id' => $employeeRoster->shift_id ?? null,
                'shiftgroup_id' => $employeeRoster->shiftgroup_id,
                'shift_start_time' => $employeeRoster->shift->start_time ?? null,
                'shift_end_time' => $employeeRoster->shift->end_time ?? null,
                'user_type' => 'Employee',
                'first_in' => null,
                'last_out' => null,
                'working_minutes' => 0,
                'break_minutes' => 0,
                'late_minutes' => 0,
                'early_exit_minutes' => 0,
                'overtime_minutes' => 0,
                'total_punch' => 0,
                'status' => $status,
                'remarks' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if (!empty($rows)) {
            DB::table('studentattendances')->insert($rows);
        }

        Log::info('Employee attendance generated for school: ' . $this->schoolUsername);
    }

    protected function resolveAttendanceStatus($studentShift,$userType): string
    {
        $attendanceDate = Carbon::parse($this->attendanceDate)->format('Y-m-d');

        $isHoliday = Holiday::query()
            ->where('school_username', $this->schoolUsername)
            ->where('holiday_status', 1)
            ->where('holiday_type', $userType)
            ->where('from_date', '<=', $attendanceDate)
            ->where('to_date', '>=', $attendanceDate)
            ->exists();

        if ($isHoliday) {
            return 'Holiday';
        }

        $currentDay = Carbon::parse($this->attendanceDate)->format('l');

        $isWeekend = Weekend::query()
            ->where('school_username', $this->schoolUsername)
            ->where('weekend_status', 1)
            ->where('weekend_day', $currentDay)
            ->exists();

        if ($isWeekend) {
            return 'Weekend';
        }

        if ($userType == 'Student') {
            return $studentShift?->attendance_default_status ?? 'Absent';
        } else {
            return 'Absent';
        }
    }

    protected function resolveEmployeeAttendanceStatus(Employeeroster $employeeRoster): string
    {
        $attendanceDate = Carbon::parse($this->attendanceDate)->format('Y-m-d');

       
        if ((int) $employeeRoster->is_weekend === 1) {
            return 'Weekend';
        }

        return 'Absent';
    }

    public function failed(\Throwable $exception)
    {
        Log::error('AttendanceJob failed: ' . $exception->getMessage(), [
            'school_username' => $this->schoolUsername,
            'student_shift_id' => $this->studentShiftId,
            'attendance_date' => $this->attendanceDate,
            'exception' => $exception->getMessage(),
        ]);
    }
}
