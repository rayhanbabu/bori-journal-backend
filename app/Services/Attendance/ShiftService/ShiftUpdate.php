<?php

namespace App\Services\Attendance\ShiftService;

use App\Models\Shift;
use Illuminate\Support\Facades\DB;

class ShiftUpdate
{
    public function handle($request, $school_username, $id)
    {
        DB::beginTransaction();
        try {
            $user_auth = user();
            $model = Shift::findOrFail($id);

            $validator = validator($request->all(), [
                'shift_name' => 'required|unique:shifts,shift_name,' . $id . ',id,school_username,' . $school_username,
                'color' => 'required|string|max:20',
                'initial' => 'required|string|max:5|unique:shifts,initial,' . $id . ',id,school_username,' . $school_username,
                'start_time' => 'required|date_format:H:i',
                'end_time' => 'required|date_format:H:i',
                'late_after' => 'nullable|date_format:H:i',
                'early_leave_before' => 'nullable|date_format:H:i',
                'break_start' => 'nullable|required_with:break_end|date_format:H:i',
                'break_end' => 'nullable|required_with:break_start|date_format:H:i',
                'is_night_shift' => 'nullable|boolean',
                'status' => 'nullable|boolean',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $isNightShift = (bool) ($request->is_night_shift ?? false);

            $breakMinutes = Shift::calculateBreakMinutes(
                $request->break_start,
                $request->break_end,
                $isNightShift
            );
            $workingMinutes = Shift::calculateWorkingMinutes(
                $request->start_time,
                $request->end_time,
                $request->break_start,
                $request->break_end,
                $isNightShift
            );

            $model->shift_name = $request->shift_name;
            $model->color = $request->color;
            $model->initial = $request->initial;
            $model->shift_status = $request->status ?? $model->shift_status;
            $model->start_time = $request->start_time;
            $model->end_time = $request->end_time;
            $model->late_after = $request->late_after;
            $model->early_leave_before = $request->early_leave_before;
            $model->break_start = $request->break_start;
            $model->break_end = $request->break_end;
            $model->break_minuties = $breakMinutes;
            $model->working_minutes = $workingMinutes;
            $model->is_night_shift = $isNightShift;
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
