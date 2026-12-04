<?php

namespace App\Services\Setting\ArchiveauthorService;

use App\Models\Archiveauthor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ArchiveauthorAdd
{
    public function handle(Request $request, $school_username)
    {
        $validator = validator($request->all(), ArchiveauthorRules::rules($request, $school_username));

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        DB::beginTransaction();
        try {
            $model = new Archiveauthor();
            $model->school_username = $school_username;
            ArchiveauthorRules::fill($model, $request, $school_username);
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
