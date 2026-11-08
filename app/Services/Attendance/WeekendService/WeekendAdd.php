<?php

namespace App\Services\Attendance\WeekendService;

use App\Models\Weekend;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WeekendAdd
{
    public function handle(Request $request, $school_username)
    {
        DB::beginTransaction();
        try {
            $validator = validator($request->all(), [
                'weekend_day' => 'required|in:Saturday,Sunday,Monday,Tuesday,Wednesday,Thursday,Friday|unique:weekends,weekend_day,NULL,id,school_username,' . $school_username,
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $user_auth = user();

            $model = new Weekend();
            $model->weekend_day = $request->weekend_day;
            $model->weekend_status = $request->status ?? true;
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
