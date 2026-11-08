<?php

namespace App\Services\Attendance\StudentAttendanceService;

use App\Models\Device;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AttendanceGetRequest
{
    public function handle(Request $request)
    {
        $serialNumber = $request->query('SN');

        Log::info('AttendanceGetRequest', [
            'serialNumber' => $serialNumber,
            'request' => $request->all(),
        ]);

        if (!$serialNumber) {
            Log::error('SN query parameter is required');

            return response('OK', 200)->header('Content-Type', 'text/plain');
        }

        $device = Device::where('serial_number', $serialNumber)->first();

        if (!$device) {
            Log::error('Device not found', ['serial_number' => $serialNumber]);

            return response('OK', 200)->header('Content-Type', 'text/plain');
        }

        $device->last_seen_at = now();
        $device->save();

        return response('OK', 200)->header('Content-Type', 'text/plain');
    }
}
