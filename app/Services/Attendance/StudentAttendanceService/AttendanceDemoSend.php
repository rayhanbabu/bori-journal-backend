<?php

namespace App\Services\Attendance\StudentAttendanceService;

use App\Jobs\AttendanceUpdateJob;
use App\Models\Device;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Models\Deviceuser;

class AttendanceDemoSend
{
    public function handle(Request $request, $school_username)
    {
        $validator = validator($request->all(), [
            'device_id' => 'required|integer|exists:devices,id',
            'device_user_id' => 'required|exists:deviceusers,device_user_id',
            'record_id' => 'required|integer',
            'punch_time' => 'nullable|date_format:Y-m-d H:i:s',
            'verify_state' => 'nullable|integer',
            'event_type' => 'nullable|integer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $deviceKey = (int) trim((string) $request->device_id, "\"'");
        $deviceUserId = (int) trim((string) $request->device_user_id, "\"'");
        $recordId = (int) trim((string) $request->record_id, "\"'");
        $punchTime = $request->filled('punch_time')
            ? Carbon::parse(trim((string) $request->punch_time, "\"'"))->format('Y-m-d H:i:s')
            : now()->format('Y-m-d H:i:s');
        $verifyState = (int) ($request->verify_state ?? 1);
        $eventType = (int) ($request->event_type ?? 0);

        $device = Device::query()
            ->where('school_username', $school_username)
            ->where('device_status', 1)
            ->where(function ($query) use ($deviceKey) {
                $query->where('id', $deviceKey)
                    ->orWhere('serial_number', $deviceKey);
            })
            ->first();

        if (!$device) {
            return response()->json([
                'message' => 'Device not found for this school',
            ], 404);
        }

        $deviceUser = Deviceuser::query()
            ->where('school_username', $school_username)
            ->where('device_user_id', $deviceUserId)
            ->first();

        if (!$deviceUser) {
            return response()->json([
                'message' => 'Student not found for this device_user_id',
            ], 404);
        }

        $userId = (int) $deviceUser->user_id;
        $userType = $deviceUser->user_type;

        $rawData = $request->raw_data;
        if (is_array($rawData)) {
            $rawData = json_encode($rawData);
        }
        if ($rawData === null || $rawData === '') {
            $rawData = json_encode([
                'device_id' => $deviceKey,
                'device_user_id' => $deviceUserId,
                'user_id' => $userId,
                'record_id' => $recordId,
                'punch_time' => $punchTime,
                'source' => 'attendance-demo-send',
            ]);
        }

        AttendanceUpdateJob::dispatchSync(
            $school_username,
            $device->id,
            $userId,
            $deviceUserId,
            $userType,
            $recordId,
            $punchTime,
            $verifyState,
            $eventType,
            $rawData
        );

        return response()->json([
            'message' => 'Attendance punch processed successfully',
            'data' => [
                'device_id' => $device->id,
                'serial_number' => $device->serial_number,
                'device_user_id' => $deviceUserId,
                'record_id' => $recordId,
                'punch_time' => $punchTime,
            ],
        ], 200);
    }
}
