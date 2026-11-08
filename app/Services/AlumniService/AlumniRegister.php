<?php

namespace App\Services\AlumniService;

use App\Models\User;
use App\Models\User_role;
use App\Models\Alumni;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Exception;

class AlumniRegister
{
    public function handle(Request $request, $school_username)
    {
          DB::beginTransaction();
          try {
              $validator = validator($request->all(), [
                 'name' => 'required',
                 'email' => 'required|unique:users,email',
                 'phone' => 'required|unique:users,phone',
                 'batch_id' => 'required|integer|exists:batches,id',
                 'password' => 'required|regex:/^[a-zA-Z\d]*$/|min:6',
                 'profile_picture' => 'image|mimes:jpeg,png,jpg|max:600',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

           

            $noSpace = str_replace(' ', '', $request->name);
            $username = substr($noSpace, 0, 10).$request->phone;

            $user = new User();
            $user->name = $request->name;
            $user->email = $request->email;
            $user->phone = $request->phone;
            $user->password = bcrypt($request->password);
            $user->username = $username;
             $user->status = 0;

            if ($request->hasfile('profile_picture')) {
                $user->profile_picture = $this->uploadFile($request->file('profile_picture'), 'profile_picture');
            }

            $user->save();

             User_role::create([
                 'user_id' => $user->id,
                 'role_type' => 'Alumni',
                 'created_by' =>  $user->id,
            ]);
 

            $alumni = new Alumni();
            $alumni->user_id = $user->id;
            $alumni->school_username = $request->school_username;
            $alumni->batch_id = $request->batch_id;
            $alumni->current_address = $request->current_address;
            $alumni->permanent_address = $request->permanent_address;
            $alumni->organization = $request->organization;
            $alumni->designation = $request->designation;
            $alumni->save();

            DB::commit();

            return response()->json([
                  'message' => 'Alumni added successfully',
              ], 200);

          } catch (\Exception $e) {
              DB::rollback();
               return response()->json([
                   'message' => 'Failed to Add Alumni',
                   'error' => $e->getMessage(),
               ], 500);
         }
    }

    private function uploadFile($file, $prefix)
    {
        $fileName = $prefix . rand() . '.' . $file->getClientOriginalExtension();
        $file->move(public_path('uploads/admin'), $fileName);
        return $fileName;
    }
}
