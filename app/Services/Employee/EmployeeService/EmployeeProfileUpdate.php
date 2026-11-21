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
                'title' => 'nullable|string|max:255',
                'name' => 'required|string|max:255',
                'email' => 'required|email|unique:users,email,' . $employee->user_id,
                'phone' => 'required|unique:users,phone,' . $employee->user_id,
                'profile_picture' => 'nullable|image|mimes:jpeg,png,jpg|max:600',
                'country' => 'nullable|string|max:255',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $employee->user->name = $request->name;
            $employee->user->email = $request->email;
            $employee->user->phone = $request->phone;

            $employee->title = $request->title;
            $employee->name = $request->name;
            $employee->country = $request->country;
            $employee->updated_by = $user_auth->id;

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
