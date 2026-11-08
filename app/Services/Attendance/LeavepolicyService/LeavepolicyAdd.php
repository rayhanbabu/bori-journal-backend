<?php

namespace App\Services\Attendance\LeavepolicyService;

use App\Models\Leavepolicy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LeavepolicyAdd
{
    public function handle(Request $request, $school_username)
    {
        DB::beginTransaction();
        try {
            $validator = validator($request->all(), [
                'leavepolicy_name' => 'required|string|max:255|unique:leavepolicies,leavepolicy_name,NULL,id,school_username,' . $school_username,
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $user_auth = user();

            $model = new Leavepolicy();
            $model->leavepolicy_name = $request->leavepolicy_name;
            $model->leavepolicy_status = $request->status ?? true;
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
