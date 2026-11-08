<?php

namespace App\Services\Attendance\LeavepolicyService;

use App\Models\Leavepolicy;
use Illuminate\Support\Facades\DB;

class LeavepolicyUpdate
{
    public function handle($request, $school_username, $id)
    {
        DB::beginTransaction();
        try {
            $user_auth = user();
            $model = Leavepolicy::where('school_username', $school_username)->findOrFail($id);

            $validator = validator($request->all(), [
                'leavepolicy_name' => 'required|string|max:255|unique:leavepolicies,leavepolicy_name,' . $id . ',id,school_username,' . $school_username,
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $model->leavepolicy_name = $request->leavepolicy_name;
            $model->leavepolicy_status = $request->status ?? $model->leavepolicy_status;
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
