<?php
namespace App\Services\Setting\ContactusService;

use App\Models\Contactus;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exception;
use Illuminate\Validation\Rule;

class ContactusUpdate
{
    public function handle($request,$school_username, $id)
    {

        DB::beginTransaction();
        try {

            $user_auth =user();
            $model = Contactus::findOrFail($id);
            $validator = validator($request->all(), [
                  'name' => 'required|string|max:255',
                  'email' => 'nullable|email|max:255',
            ]);
            

         if ($validator->fails()) {
             return response()->json([
                 'message' => 'Validation failed',
                 'errors' => $validator->errors(),
              ], 422);
          }

            $model->name = $request->name;
            $model->phone = $request->phone;
            $model->email = $request->email;
            $model->subject = $request->subject;
            $model->message = $request->message;
            $model->comment = $request->comment;
            $model->text1 = $request->text1;
            $model->text2 = $request->text2;
            $model->text3 = $request->text3;
            $model->text4 = $request->text4;
            $model->status = $request->status;
          
          
            $model->save();

          DB::commit();

            return response()->json([
                'message' => 'Data updated successfully',
            ], 200);

        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update school',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

   

}
