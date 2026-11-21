<?php
namespace App\Services\Setting\ContributionService;

use App\Models\Contribution;
use Illuminate\Support\Facades\DB;

class ContributionUpdate
{
    public function handle($request,$school_username, $id)
    {

        DB::beginTransaction();
        try {

            $user_auth = user();
            $model = Contribution::where('school_username', $school_username)->findOrFail($id);

            $validator = validator($request->all(), [
                'contribution_name' => 'required|string|max:255|unique:contributions,contribution_name,' . $id . ',id,school_username,' . $school_username,
                'serial' => 'nullable|integer',
                'status' => 'nullable|boolean',
            ]);

         if ($validator->fails()) {
             return response()->json([
                 'message' => 'Validation failed',
                 'errors' => $validator->errors(),
              ], 422);
          }

          $model->contribution_name = $request->contribution_name;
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
                'message' => 'Failed to update contribution',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

}
