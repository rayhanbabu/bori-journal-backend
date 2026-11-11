<?php

namespace App\Services\Employee\EmployeeService;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class EmployeeProfileUpdate
{
    public function handle($request, $school_username)
    {
        DB::beginTransaction();

        try {
            $user_auth = user();
            $roleType = $user_auth->user_role->role_type;

            if ($roleType !== 'Employee') {
                return response()->json([
                    'message' => 'You are not authorized to update employee profile',
                ], 403);
            }

            $employee = $user_auth->employee;

            if (!$employee || $employee->school_username !== $school_username) {
                return response()->json([
                    'message' => 'You are not authorized to update employee profile',
                ], 403);
            }

            $validator = validator($request->all(), [
                'english_name' => 'required',
                'bangla_name' => 'required',
                'father_name' => 'nullable|string',
                'mother_name' => 'nullable|string',
                'present_address' => 'nullable|string',
                'permanent_address' => 'nullable|string',
                'biography' => 'nullable|string',
                'biography_bn' => 'nullable|string',
                'email' => 'required|unique:users,email,' . $employee->user_id,
                'phone' => 'required|unique:users,phone,' . $employee->user_id,
                'profile_picture' => 'nullable|image|mimes:jpeg,png,jpg|max:600',
                'dob' => 'nullable|date',
                'gender' => 'nullable|in:Male,Female,Other',
                'blood_group' => 'nullable|in:A+,A-,B+,B-,AB+,AB-,O+,O-',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $employee->user->name = $request->english_name;
            $employee->user->email = $request->email;
            $employee->user->phone = $request->phone;

            $employee->bangla_name = $request->bangla_name;
            $employee->english_name = $request->english_name;
            $employee->father_name = $request->father_name;
            $employee->mother_name = $request->mother_name;
            $employee->present_address = $request->present_address;
            $employee->permanent_address = $request->permanent_address;
            $employee->biography = $request->biography;
            $employee->biography_bn = $request->biography_bn;
            $employee->updated_by = $user_auth->id;


            $employee->dob = $request->dob;
            $employee->gender = $request->gender ?? $employee->gender;
            $employee->blood_group = $request->blood_group ?? $employee->blood_group;

            if ($request->hasFile('profile_picture')) {
                $this->handleProfilePictureUpload($request, $employee);
            }

            $employee->user->save();
            $employee->save();

            DB::commit();

            Cache::forget("user_info_{$employee->user_id}");

            return response()->json([
                'message' => 'Profile updated successfully',
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update employee profile',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    private function handleProfilePictureUpload($request, $employee)
    {
        $path = public_path('uploads/admin') . '/' . $employee->user->profile_picture;
        if ($employee->user->profile_picture && File::exists($path)) {
            File::delete($path);
        }

        $image = $request->file('profile_picture');
        $fileName = 'profile_picture' . rand() . '.' . $image->getClientOriginalExtension();
        $image->move(public_path('uploads/admin'), $fileName);
        $employee->user->profile_picture = $fileName;
    }
}
