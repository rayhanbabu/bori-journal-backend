<?php

namespace App\Services\Attendance\SubunitService;

use App\Models\Subunit;
use Illuminate\Support\Facades\DB;

class SubunitUpdate
{
    public function handle($request, $school_username, $id)
    {
        DB::beginTransaction();
        try {
            $user_auth = user();
            $model = Subunit::where('school_username', $school_username)->findOrFail($id);

            $validator = validator($request->all(), [
                'subunit_name' => 'required|string|max:255|unique:subunits,subunit_name,' . $id . ',id,school_username,' . $school_username,
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $model->subunit_name = $request->subunit_name;
            $model->subunit_status = $request->status ?? $model->subunit_status;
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
