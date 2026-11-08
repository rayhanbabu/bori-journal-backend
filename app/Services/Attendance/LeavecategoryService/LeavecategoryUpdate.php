<?php

namespace App\Services\Attendance\LeavecategoryService;

use App\Models\Leavecategory;
use Illuminate\Support\Facades\DB;

class LeavecategoryUpdate
{
    public function handle($request, $school_username, $id)
    {
        DB::beginTransaction();
        try {
            $user_auth = user();
            $model = Leavecategory::where('school_username', $school_username)->findOrFail($id);

            $validator = validator($request->all(), [
                'leavecategory_name' => 'required|string|max:255|unique:leavecategories,leavecategory_name,' . $id . ',id,school_username,' . $school_username,
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $model->leavecategory_name = $request->leavecategory_name;
            $model->leavecategory_status = $request->status ?? $model->leavecategory_status;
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
