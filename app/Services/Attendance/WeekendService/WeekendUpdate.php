<?php

namespace App\Services\Attendance\WeekendService;

use App\Models\Weekend;
use Illuminate\Support\Facades\DB;

class WeekendUpdate
{
    public function handle($request, $school_username, $id)
    {
        DB::beginTransaction();
        try {
            $user_auth = user();
            $model = Weekend::where('school_username', $school_username)->findOrFail($id);

            $validator = validator($request->all(), [
                'weekend_day' => 'required|in:Saturday,Sunday,Monday,Tuesday,Wednesday,Thursday,Friday|unique:weekends,weekend_day,' . $id . ',id,school_username,' . $school_username,
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $model->weekend_day = $request->weekend_day;
            $model->weekend_status = $request->status ?? $model->weekend_status;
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
