<?php

namespace App\Services\Setting\ArchiveService;

use App\Models\Archive;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ArchiveAdd
{
    public function handle(Request $request, $school_username)
    {
        $validator = validator($request->all(), ArchiveRules::rules($school_username));

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        DB::beginTransaction();
        try {
            $user_auth = user();

            $model = new Archive();
            $model->school_username = $school_username;
            ArchiveRules::fill($model, $request);

            if (!$model->title) {
                DB::rollback();

                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => ['title' => ['The title field is required (the linked submission has no title).']],
                ], 422);
            }

            ArchiveRules::uploadFile($model, $request, $school_username);
            $model->created_by = $user_auth->id;
            $model->save();

            DB::commit();

            return response()->json([
                'message' => 'Data added successfully',
                'data' => $model,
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
