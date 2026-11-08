<?php

namespace App\Services\Attendance\DeviceService;

use App\Models\Device;
use Illuminate\Support\Facades\DB;

class DeviceUpdate
{
    public function handle($request, $school_username, $id)
    {
        DB::beginTransaction();
        try {
            $user_auth = user();
            $model = Device::findOrFail($id);

            $validator = validator($request->all(), [
                'serial_number' => 'required|unique:devices,serial_number,' . $id,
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

            $model->serial_number = $request->serial_number;
            $model->device_name = $request->device_name;
            $model->ip_address = $request->ip_address;
            $model->location = $request->location;
            $model->device_status = $request->status ?? $model->device_status;
            $model->updated_by = $user_auth->id;
            $model->save();

            DB::commit();

            return response()->json([
                'message' => 'Data updated successfully',
            ], 200);
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update school',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
