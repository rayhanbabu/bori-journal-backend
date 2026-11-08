<?php

namespace App\Services\Attendance\WorkplaceService;

use App\Models\Workplace;
use Illuminate\Support\Facades\DB;

class WorkplaceUpdate
{
    public function handle($request, $school_username, $id)
    {
        DB::beginTransaction();
        try {
            $user_auth = user();
            $model = Workplace::where('school_username', $school_username)->findOrFail($id);

            $validator = validator($request->all(), [
                'workplace_name' => 'required|string|max:255|unique:workplaces,workplace_name,' . $id . ',id,school_username,' . $school_username,
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $model->workplace_name = $request->workplace_name;
            $model->workplace_status = $request->status ?? $model->workplace_status;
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
