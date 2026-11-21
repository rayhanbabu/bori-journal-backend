<?php

namespace App\Services\Employee\EmployeeService;

use App\Models\Employee;
use App\Models\User;
use App\Models\User_role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EmployeeAdd
{
    public function handle(Request $request)
    {
        DB::beginTransaction();
         try {

            $user_auth = user();
            $noSpace = str_replace(' ', '', $request->name);
            $username = substr($noSpace, 0, 10).$request->phone;

              $validator = validator($request->all(), [
                 'title' => 'nullable|string|max:255',
                 'name' => 'required|string|max:255',
                 'phone' => 'required|unique:users,phone',
                 'email' => 'required|email|unique:users,email',
                 'password' => 'required|string|min:6',
                 'profile_picture' => 'nullable|image|mimes:jpeg,png,jpg|max:600',
                 'designation_id' => 'nullable|integer|exists:designations,id',
                 'country' => 'nullable|string|max:255',
            ]);

            if($validator->fails()) {
                return response()->json([
                     'message' => 'Validation failed',
                     'errors' => $validator->errors(),
                 ], 422);
             }

            $user = new User();
            $user->name = $request->name;
            $user->email = $request->email;
            $user->phone = $request->phone;
            $user->status = 1;
            $user->password = bcrypt($request->password);
            $user->username = $username;

            if ($request->hasfile('profile_picture')) {
                $user->profile_picture = $this->uploadFile($request->file('profile_picture'), 'profile_picture');
            }

            $user->save();

            User_role::create([
                'user_id' => $user->id,
                'role_type' => 'Employee',
                'created_by' => $user_auth->id,
            ]);

            $Employee = new Employee();
            $Employee->user_id = $user->id;
            $Employee->school_username = $request->school_username;
            $Employee->designation_id = $request->designation_id;
            $Employee->title = $request->title;
            $Employee->name = $request->name;
            $Employee->country = $request->country;
            $Employee->created_by = $user_auth->id;
            $Employee->save();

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

    private function uploadFile($file, $prefix)
    {
        $fileName = $prefix . rand() . '.' . $file->getClientOriginalExtension();
        $file->move(public_path('uploads/admin'), $fileName);
        return $fileName;
    }

  }
