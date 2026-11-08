<?php

namespace App\Services\Attendance\StudentAttendanceService;

use App\Jobs\AttendanceUpdateJob;
use App\Models\Device;
use App\Models\School;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Models\Deviceuser;

class AttendanceDeviceSend
{
    public function handle(Request $request)
    {
        $serialNumber = $request->query('SN') ?? $request->input('SN');
        $table = $request->query('table') ?? $request->input('table');

        if (!$serialNumber) {
            return response('OK', 200)->header('Content-Type', 'text/plain');
        }

        $device = Device::query()
            ->where('serial_number', $serialNumber)
            ->where('device_status', 1)
            ->first();

        if (!$device) {
            return response('OK', 200)->header('Content-Type', 'text/plain');
        }

       
        if (strtoupper((string) $table) !== 'ATTLOG') {
            return response('OK', 200)->header('Content-Type', 'text/plain');
        }

        $body = $request->getContent();
        $rawData = preg_split("/\r\n|\n|\r/", trim((string) $body));

        Log::info('AttendanceDeviceSend', [
            'serial_number' => $serialNumber,
            'rawData' => $rawData,
        ]);

        $attendanceTime = School::query()
            ->where('school_username', $device->school_username)
            ->value('attendance_time');
        $useSoftwareTime = ($attendanceTime ?? 'Software') === 'Software';

        $queued = 0;

        foreach ($rawData as $line) {
            $line = trim($line);

            if ($line === '') {
                continue;
            }

            $parts = preg_split("/\t+/", $line);

            if (count($parts) < 2) {
                continue;
            }

            $deviceUserId = (int) $parts[0];
            $punchTimeRaw = trim($parts[1]);
            $verifyState = isset($parts[2]) ? (int) $parts[2] : 0;
            $eventType = isset($parts[3]) ? (int) $parts[3] : 0;
            $lastField = isset($parts[count($parts) - 1]) ? (int) $parts[count($parts) - 1] : 0;

            if ($deviceUserId <= 0) {
                continue;
            }

            try {
                $devicePunchTime = Carbon::parse($punchTimeRaw)->format('Y-m-d H:i:s');
                $punchTime = $useSoftwareTime
                    ? Carbon::now()->format('Y-m-d H:i:s')
                    : $devicePunchTime;
            } catch (\Exception $e) {
                Log::error('AttendanceDeviceSend invalid punch_time', [
                    'line' => $line,
                    'error' => $e->getMessage(),
                ]);
                continue;
            }

            // Device ATTLOG often has no real record_id (last field is 0).
            // Use last field when valid, otherwise generate from user + punch time.
            $recordId = $lastField > 0
                ? $lastField
                : (int) sprintf('%u', crc32($device->id . '|' . $deviceUserId . '|' . $punchTime));

             $deviceUser = Deviceuser::query()
                ->where('school_username', $device->school_username)
                ->where('device_user_id', $deviceUserId)
                ->first();

            if (!$deviceUser) {
                Log::warning('AttendanceDeviceSend skipped: device user not found for device_user_id', [
                    'school_username' => $device->school_username,
                    'device_user_id' => $deviceUserId,
                    'line' => $line,
                ]);
                continue;
            }

            $userId = (int) $deviceUser->user_id;
            $userType = $deviceUser->user_type;
            // Log::info('AttendanceDeviceSend user_id', [
            //     'user_id' => $userId,
            // ]);

            AttendanceUpdateJob::dispatch(
                $device->school_username,
                $device->id,
                $userId,
                $deviceUserId,
                $userType,
                $recordId,
                $punchTime,
                $verifyState,
                $eventType,
                $line
            );

            $queued++;
        }

        // Log::info('AttendanceDeviceSend processed', [
        //     'serial_number' => $serialNumber,
        //     'device_id' => $device->id,
        //     'user_id' => $userId,
        //     'device_user_id' => $deviceUserId,
        //     'record_id' => $recordId,
        //     'punch_time' => $punchTime,
        //     'verify_state' => $verifyState,
        //     'event_type' => $eventType,
        //     'line' => $line,
        //     'queued' => $queued,
        // ]);

        return response('OK', 200)->header('Content-Type', 'text/plain');
    }
}
