<?php

namespace App\Services\Attendance\ShiftgroupService;

use App\Jobs\SyncShiftgroupWeekendJob;
use App\Models\Shiftgroup;
use Illuminate\Support\Facades\DB;

class ShiftgroupUpdate
{
    public function handle($request, $school_username, $id)
    {
        DB::beginTransaction();
        try {
            $user_auth = user();
            $model = Shiftgroup::where('school_username', $school_username)->findOrFail($id);

            $validator = validator($request->all(), [
                'shiftgroup_name' => 'required|string|max:255|unique:shiftgroups,shiftgroup_name,' . $id . ',id,school_username,' . $school_username,
                'shiftgroup_isdefault' => 'nullable|boolean',
                'weekend' => 'nullable|array',
                'weekend.*' => 'in:Saturday,Sunday,Monday,Tuesday,Wednesday,Thursday,Friday',
                'shift_type' => 'nullable|in:Single,Multiple',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $model->shiftgroup_name = $request->shiftgroup_name;
            $model->shiftgroup_status = $request->status ?? $model->shiftgroup_status;
            $model->shift_type = $request->shift_type ?? $model->shift_type;

            $weekendUpdated = false;
            if ($request->has('weekend')) {
                $model->weekend = $request->weekend ?? [];
                $weekendUpdated = true;
            }

            if ($request->has('shiftgroup_isdefault')) {
                $model->shiftgroup_isdefault = $request->boolean('shiftgroup_isdefault');
            }

            $model->updated_by = $user_auth->id;
            $model->save();

            if ($weekendUpdated) {
                SyncShiftgroupWeekendJob::dispatch(
                    $school_username,
                    $model->id,
                    $model->weekend ?? []
                );
            }

            DB::commit();

            return response()->json([
                'message' => 'Data updated successfully',
                'weekend_sync_queued' => $weekendUpdated,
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
