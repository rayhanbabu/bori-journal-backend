<?php
namespace App\Services\Setting\EmailtamplateService;

use App\Models\Emailtamplate;
use Illuminate\Support\Facades\DB;

class EmailtamplateUpdate
{
    public function handle($request,$school_username, $id)
    {

        DB::beginTransaction();
        try {

            $user_auth = user();
            $model = Emailtamplate::where('school_username', $school_username)->findOrFail($id);

            $validator = validator($request->all(), [
                'category_name' => 'required|string|max:255|unique:emailtamplates,category_name,' . $id . ',id,school_username,' . $school_username,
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

          $model->category_name = $request->category_name;
          $model->subject = $request->subject;
          $model->message = $request->message;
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
                'message' => 'Failed to update email template',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

}
