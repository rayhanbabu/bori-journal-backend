<?php
namespace App\Services\Setting\SupplementaryfileService;

use App\Models\Supplementaryfile;
use Illuminate\Support\Facades\DB;

class SupplementaryfileUpdate
{
    public function handle($request,$school_username, $id)
    {

        DB::beginTransaction();
        try {

            $user_auth = user();
            $model = Supplementaryfile::where('school_username', $school_username)->findOrFail($id);

            $validator = validator($request->all(), [
                'file_name' => 'required|string|unique:supplementaryfiles,file_name,' . $id . ',id,school_username,' . $school_username,
                'serial' => 'nullable|integer',
                'status' => 'nullable|boolean',
            ]);

         if ($validator->fails()) {
             return response()->json([
                 'message' => 'Validation failed',
                 'errors' => $validator->errors(),
              ], 422);
          }

          $model->file_name = $request->file_name;
          $model->serial = $request->serial;
          $model->status = $request->status ?? $model->status;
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
                'message' => 'Failed to update supplementary file',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

}
