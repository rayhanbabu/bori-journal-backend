<?php

namespace App\Services\Attendance\LeaveconfigerService;

use App\Models\Leaveconfiger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class LeaveconfigerAdd
{
    public function handle(Request $request, $school_username)
    {
        DB::beginTransaction();
        try {
            $validator = validator($request->all(), [
                'leavecategory_id' => [
                    'required',
                    Rule::exists('leavecategories', 'id')->where(function ($query) use ($school_username) {
                        return $query->where('school_username', $school_username);
                    }),
                    Rule::unique('leaveconfigers')->where(function ($query) use ($school_username, $request) {
                        return $query->where('school_username', $school_username)
                            ->where('leavepolicy_id', $request->leavepolicy_id);
                    }),
                ],
                'leavepolicy_id' => [
                    'required',
                    Rule::exists('leavepolicies', 'id')->where(function ($query) use ($school_username) {
                        return $query->where('school_username', $school_username);
                    }),
                ],
                'max_leave_day' => 'required|integer|min:0',
                'max_leave_day_per_month' => 'required|integer|min:0',
                'max_consecutive_leave_day' => 'required|integer|min:0',
                'apply_leave_before_day' => 'required|integer|min:0',
                'diffrence_day_after_apply_leave' => 'required|integer|min:0',
                'is_single_approval' => 'nullable|boolean',
                'is_sequential_approval' => 'nullable|boolean',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $user_auth = user();

            $model = new Leaveconfiger();
            $model->leavecategory_id = $request->leavecategory_id;
            $model->leavepolicy_id = $request->leavepolicy_id;
            $model->max_leave_day = $request->max_leave_day;
            $model->max_leave_day_per_month = $request->max_leave_day_per_month;
            $model->max_consecutive_leave_day = $request->max_consecutive_leave_day;
            $model->apply_leave_before_day = $request->apply_leave_before_day;
            $model->diffrence_day_after_apply_leave = $request->diffrence_day_after_apply_leave;
            $model->is_single_approval = $request->is_single_approval ?? false;
            $model->is_sequential_approval = $request->is_sequential_approval ?? false;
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
