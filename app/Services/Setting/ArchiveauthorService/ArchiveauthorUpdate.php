<?php

namespace App\Services\Setting\ArchiveauthorService;

use App\Models\Archiveauthor;
use Illuminate\Support\Facades\DB;

class ArchiveauthorUpdate
{
    public function handle($request, $school_username, $id)
    {
        $model = Archiveauthor::where('school_username', $school_username)->find($id);

        if (!$model) {
            return response()->json([
                'status' => 'error',
                'message' => 'Archive author not found',
            ], 404);
        }

        $validator = validator($request->all(), ArchiveauthorRules::rules($request, $school_username, $model->id));

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        DB::beginTransaction();
        try {
            ArchiveauthorRules::fill($model, $request, $school_username);
            $model->save();

            DB::commit();

            return response()->json([
                'message' => 'Data updated successfully',
                'data' => $model,
            ], 200);

        } catch (\Exception $e) {
            DB::rollback();

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update archive author',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
