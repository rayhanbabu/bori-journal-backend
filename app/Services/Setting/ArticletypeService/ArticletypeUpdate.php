<?php
namespace App\Services\Setting\ArticletypeService;

use App\Models\Articletype;
use Illuminate\Support\Facades\DB;

class ArticletypeUpdate
{
    public function handle($request,$school_username, $id)
    {

        DB::beginTransaction();
        try {

            $user_auth = user();
            $model = Articletype::where('school_username', $school_username)->findOrFail($id);

            $validator = validator($request->all(), [
                'article_type_name' => 'required|string|max:255|unique:articletypes,article_type_name,' . $id . ',id,school_username,' . $school_username,
                'serial' => 'nullable|integer',
                'status' => 'nullable|boolean',
            ]);

         if ($validator->fails()) {
             return response()->json([
                 'message' => 'Validation failed',
                 'errors' => $validator->errors(),
              ], 422);
          }

          $model->article_type_name = $request->article_type_name;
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
                'message' => 'Failed to update article type',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

}
