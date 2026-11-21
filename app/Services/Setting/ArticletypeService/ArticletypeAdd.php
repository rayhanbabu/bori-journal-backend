<?php

namespace App\Services\Setting\ArticletypeService;

use App\Models\Articletype;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ArticletypeAdd
{
    public function handle(Request $request,$school_username)
    {

        DB::beginTransaction();
        try {
            $validator = validator($request->all(), [
                'article_type_name' => 'required|string|max:255|unique:articletypes,article_type_name,NULL,id,school_username,' . $school_username,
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

            $model = new Articletype();
            $model->school_username = $school_username;
            $model->article_type_name = $request->article_type_name;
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
