<?php

namespace App\Services\Attendance\UnitService;

use App\Models\Unit;
use Illuminate\Support\Facades\DB;

class UnitUpdate
{
    public function handle($request, $school_username, $id)
    {
        DB::beginTransaction();
        try {
            $user_auth = user();
            $model = Unit::where('school_username', $school_username)->findOrFail($id);

            $validator = validator($request->all(), [
                'unit_name' => 'required|string|max:255|unique:units,unit_name,' . $id . ',id,school_username,' . $school_username,
                'serial' => 'nullable|integer',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $model->unit_name = $request->unit_name;
            $model->serial = $request->serial;
            $model->unit_status = $request->status ?? $model->unit_status;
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
