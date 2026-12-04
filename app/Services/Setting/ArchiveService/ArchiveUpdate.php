<?php

namespace App\Services\Setting\ArchiveService;

use App\Models\Archive;
use Illuminate\Support\Facades\DB;

class ArchiveUpdate
{
    public function handle($request, $school_username, $id)
    {
        $model = Archive::where('school_username', $school_username)->find($id);

        if (!$model) {
            return response()->json([
                'status' => 'error',
                'message' => 'Archive not found',
            ], 404);
        }

        $validator = validator($request->all(), ArchiveRules::rules($school_username, $model->id));

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        DB::beginTransaction();
        try {
            $user_auth = user();

            ArchiveRules::fill($model, $request);

            if (!$model->title) {
                DB::rollback();

                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => ['title' => ['The title field is required (the linked submission has no title).']],
                ], 422);
            }

            ArchiveRules::uploadFile($model, $request, $school_username);
            $model->updated_by = $user_auth->id;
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
                'message' => 'Failed to update archive',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
