<?php

namespace App\Services\Attendance\HolidayService;

use App\Models\Holiday;
use App\Models\Shiftgroup;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class HolidayUpdate
{
    public function handle($request, $school_username, $id)
    {
        DB::beginTransaction();
        try {
            $user_auth = user();

            return response()->json([
                'message' => 'Update not allowed',
            ], 400);


            $model = Holiday::where('school_username', $school_username)->findOrFail($id);

            $validator = validator($request->all(), [
                'holiday_name' => 'required|string|max:255',
                'from_date' => 'required|date',
                'to_date' => 'required|date|after_or_equal:from_date',
                'type' => 'required|in:Public,Festival,Company',
                'holiday_type' => 'required|in:Student,Employee',
                'shiftgroup_id' => [
                    Rule::requiredIf($request->input('holiday_type') === 'Employee'),
                    'nullable',
                    'integer',
                    Rule::exists('shiftgroups', 'id')->where(function ($query) use ($school_username) {
                        $query->where('school_username', $school_username);
                    }),
                ],
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $holidayType = $request->holiday_type;
            $shiftgroupId = null;

            if ($holidayType === 'Employee') {
                $shiftgroupId = Shiftgroup::query()
                    ->where('school_username', $school_username)
                    ->findOrFail($request->shiftgroup_id)->id;
            }

            $model->holiday_name = $request->holiday_name;
            $model->from_date = $request->from_date;
            $model->to_date = $request->to_date;
            $model->type = $request->type;
            $model->holiday_type = $holidayType;
            $model->shiftgroup_id = $shiftgroupId;
            $model->holiday_status = $request->status ?? $model->holiday_status;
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
