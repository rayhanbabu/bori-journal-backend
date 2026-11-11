<?php

namespace App\Services\Setting\ContactusService;

use App\Models\Contactus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Exception;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Mail;
use App\Mail\ContactMail;
use App\Models\User;

class ContactusAdd
{
    public function handle(Request $request,$school_username)
    {

        DB::beginTransaction();
        try {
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


           $user=User::where('username',$school_username)->first();
    
    
            $model = new Contactus();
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
            $model->status = 1;
            $model->school_username = $school_username;
            $model->save();

            if($user){
                // Send Email
                 Mail::to($user->email)->send(new ContactMail($model));

            }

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
