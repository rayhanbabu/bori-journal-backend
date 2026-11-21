<?php
namespace App\Services\Setting\UniversityService;

use App\Models\University;
use Illuminate\Support\Facades\DB;

class UniversityUpdate
{
    public function handle($request,$school_username, $id)
    {

        DB::beginTransaction();
        try {

            $user_auth = user();
            $model = University::where('school_username', $school_username)->findOrFail($id);

            $validator = validator($request->all(), [
                'university_name' => 'required|string|max:255|unique:universities,university_name,' . $id . ',id,school_username,' . $school_username,
                'serial' => 'nullable|integer',
                'status' => 'nullable|boolean',
            ]);

         if ($validator->fails()) {
             return response()->json([
                 'message' => 'Validation failed',
                 'errors' => $validator->errors(),
              ], 422);
          }

          $model->university_name = $request->university_name;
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
                'message' => 'Failed to update university',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

}
