<?php

namespace App\Services\Setting\EmailtamplateService;

use App\Models\Emailtamplate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EmailtamplateAdd
{
    public function handle(Request $request,$school_username)
    {

        DB::beginTransaction();
        try {
            $validator = validator($request->all(), [
                'category_name' => 'required|string|max:255|unique:emailtamplates,category_name,NULL,id,school_username,' . $school_username,
                'subject' => 'required|string|max:255',
                'message' => 'nullable|string',
                'status' => 'nullable|boolean',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $user_auth = user();

            $model = new Emailtamplate();
            $model->school_username = $school_username;
            $model->category_name = $request->category_name;
            $model->subject = $request->subject;
            $model->message = $request->message;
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
