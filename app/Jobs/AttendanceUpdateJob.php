<?php

namespace App\Jobs;

use App\Models\Attendancelog;
use App\Models\Shift;
use App\Models\Studentattendance;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class AttendanceUpdateJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $schoolUsername;
    public $deviceId;
    public $userId;
    public $deviceUserId;
    public $userType;
    public $recordId;
    public $punchTime;
    public $verifyState;
    public $eventType;
    public $rawData;

    public $tries = 3;
    public $backoff = 10;

    public function __construct(
        $schoolUsername,
        $deviceId,
        $userId,
        $deviceUserId,
        $userType,
        $recordId,
        $punchTime,
        $verifyState = 1,
        $eventType = 0,
        $rawData = null
    ) {
        $this->schoolUsername = $schoolUsername;
        $this->deviceId = $deviceId;
        $this->userId = (int) $userId;
        $this->deviceUserId = (int) $deviceUserId;
        $this->userType = $userType;
        $this->recordId = $recordId;
        $this->punchTime = $punchTime;
        $this->verifyState = $verifyState;
        $this->eventType = $eventType;
        $this->rawData = is_array($rawData) ? json_encode($rawData) : $rawData;
    }

    public function handle()
    {
        $exists = Attendancelog::query()
            ->where('device_id', $this->deviceId)
            ->where('record_id', $this->recordId)
            ->exists();

        if ($exists) {
            Log::info('AttendanceUpdateJob skipped: duplicate punch', [
                'device_id' => $this->deviceId,
                'record_id' => $this->recordId,
            ]);
            return;
        }

        if (!$this->userId) {
            Log::error('AttendanceUpdateJob failed: user_id is required', [
                'school_username' => $this->schoolUsername,
                'device_user_id' => $this->deviceUserId,
            ]);
            return;
        }

        // Log::info('AttendanceUpdateJob data', [
        //     'user_id' => $this->userId,
        //     'device_user_id' => $this->deviceUserId,
        //     'record_id' => $this->recordId,
        //     'punch_time' => $this->punchTime,
        //     'verify_state' => $this->verifyState,
        //     'event_type' => $this->eventType,
        //     'raw_data' => $this->rawData,
        //     'school_username' => $this->schoolUsername,
        //     'device_id' => $this->deviceId,
        // ]);

        $log = Attendancelog::create([
            'school_username' => $this->schoolUsername,
            'device_id' => $this->deviceId,
            'user_id' => $this->userId,
            'device_user_id' => $this->deviceUserId,
            'user_type' => $this->userType,
            'record_id' => $this->recordId,
            'punch_time' => $this->punchTime,
            'verify_state' => $this->verifyState,
            'event_type' => $this->eventType,
            'raw_data' => $this->rawData,
        ]);

        $punchTime = Carbon::parse($log->punch_time);
        $attendanceDate = $punchTime->format('Y-m-d');
        $punchTimeValue = $punchTime->format('H:i:s');

        $studentAttendance = Studentattendance::query()
            ->where('school_username', $log->school_username)
            ->where('user_id', $this->userId)
            ->where('attendance_date', $attendanceDate)
            ->first();

        if (!$studentAttendance) {
            Log::info('AttendanceUpdateJob: attendancelog saved, studentattendance row not found', [
                'school_username' => $log->school_username,
                'user_id' => $this->userId,
                'attendance_date' => $attendanceDate,
            ]);
            return;
        }

        if (empty($studentAttendance->first_in)) {
            $studentAttendance->first_in = $punchTimeValue;
        } else {
            $studentAttendance->last_out = $punchTimeValue;
        }

        $studentAttendance->total_punch = (int) $studentAttendance->total_punch + 1;

        $lockedStatuses = ['Leave', 'Holiday', 'Weekend'];
        $isLockedStatus = in_array($studentAttendance->status, $lockedStatuses, true);

        $shift = Shift::query()
            ->where('school_username', $log->school_username)
            ->where('id', $studentAttendance->shift_id)
            ->first();

        if ($shift) {
            $isNightShift = (bool) $shift->is_night_shift;

            $studentAttendance->late_minutes = Shift::calculateLateMinutes(
                $studentAttendance->first_in,
                $shift->late_after,
                $shift->start_time
            );

            $studentAttendance->early_exit_minutes = Shift::calculateEarlyExitMinutes(
                $studentAttendance->last_out,
                $shift->early_leave_before,
                $shift->end_time
            );

            $studentAttendance->overtime_minutes = Shift::calculateOvertimeMinutes(
                $studentAttendance->last_out,
                $shift->end_time,
                $isNightShift
            );

            $studentAttendance->break_minutes = (int) ($shift->break_minuties ?? 0);

            if ($studentAttendance->first_in && $studentAttendance->last_out) {
                $studentAttendance->working_minutes = max(
                    0,
                    Shift::minutesBetween(
                        $studentAttendance->first_in,
                        $studentAttendance->last_out,
                        $isNightShift
                    ) - $studentAttendance->break_minutes
                );
            }

            if (!$isLockedStatus) {
                $studentAttendance->status = 'Present';
            }
        } elseif (!$isLockedStatus) {
            $studentAttendance->status = 'Present';
        }

        $studentAttendance->save();
    }

    public function failed(\Throwable $exception)
    {
        Log::error('AttendanceUpdateJob failed: ' . $exception->getMessage(), [
            'school_username' => $this->schoolUsername,
            'device_id' => $this->deviceId,
            'user_id' => $this->userId,
            'device_user_id' => $this->deviceUserId,
            'record_id' => $this->recordId,
            'punch_time' => $this->punchTime,
        ]);
    }
}
