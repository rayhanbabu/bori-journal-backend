<?php

namespace App\Services\Setting\SupplementaryfileService;

use App\Models\Supplementaryfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SupplementaryfileAdd
{
    public function handle(Request $request,$school_username)
    {

        DB::beginTransaction();
        try {
            $validator = validator($request->all(), [
                'file_name' => 'required|string|unique:supplementaryfiles,file_name,NULL,id,school_username,' . $school_username,
                'serial' => 'nullable|integer',
                'status' => 'nullable|boolean',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $user_auth = user();

            $model = new Supplementaryfile();
            $model->school_username = $school_username;
            $model->file_name = $request->file_name;
            $model->serial = $request->serial;
            $model->status = $request->status ?? 1;
            $model->created_by = $user_auth->id;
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
