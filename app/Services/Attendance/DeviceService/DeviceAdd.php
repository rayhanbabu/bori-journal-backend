<?php

namespace App\Services\Attendance\DeviceService;

use App\Models\Device;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DeviceAdd
{
    public function handle(Request $request, $school_username)
    {
        DB::beginTransaction();
        try {
            $validator = validator($request->all(), [
                'serial_number' => 'required|unique:devices,serial_number',
                'device_name' => 'required|string|max:100',
                'ip_address' => 'nullable|string|max:50',
                'location' => 'nullable|string|max:100',
                'status' => 'nullable|integer',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $user_auth = user();

            $model = new Device();
            $model->serial_number = $request->serial_number;
            $model->device_name = $request->device_name;
            $model->ip_address = $request->ip_address;
            $model->location = $request->location;
            $model->device_status = $request->status ?? 1;
            $model->created_by = $user_auth->id;
            $model->school_username = $school_username;
            $model->save();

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
