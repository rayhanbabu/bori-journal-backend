<?php
namespace App\Services\Employee\EmployeeService;

use App\Models\Employee;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\DB;

class EmployeeUpdate
{
    public function handle($request, $school_username, $id)
    {

        DB::beginTransaction();
        try {
            $user_auth = user();
            $Employee = Employee::where('school_username', $school_username)->findOrFail($id);

            $validator = validator($request->all(), [
                 'title' => 'nullable|string|max:255',
                 'name' => 'required|string|max:255',
                 'email' => 'required|email|unique:users,email,' . $Employee->user_id,
                 'phone' => 'required|unique:users,phone,' . $Employee->user_id,
                 'profile_picture' => 'nullable|image|mimes:jpeg,png,jpg|max:600',
                 'designation_id' => 'nullable|integer|exists:designations,id',
                 'country' => 'nullable|string|max:255',
            ]);

         if ($validator->fails()) {
             return response()->json([
                 'message' => 'Validation failed',
                 'errors' => $validator->errors(),
              ], 422);
          }

             $Employee->user->name = $request->name;
             $Employee->user->email = $request->email;
             $Employee->user->phone = $request->phone;

             $Employee->designation_id = $request->designation_id;
             $Employee->title = $request->title;
             $Employee->name = $request->name;
             $Employee->country = $request->country;
             $Employee->updated_by = $user_auth->id;

             if ($request->hasFile('profile_picture')) {
                 $this->handleProfilePictureUpload($request, $Employee);
              }

             $Employee->user->save();
             $Employee->save();

            DB::commit();

            return response()->json([
                'message' => 'Data updated successfully',
            ], 200);

        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update employee',
                'error' => $e->getMessage(),
            ], 500);
        }
    }


    private function handleProfilePictureUpload($request, $Employee)
    {
        $path = public_path('uploads/admin') . '/' . $Employee->user->profile_picture;
        if ($Employee->user->profile_picture && File::exists($path)) {
            File::delete($path);
        }
        $image = $request->file('profile_picture');
        $fileName = 'profile_picture' . rand() . '.' . $image->getClientOriginalExtension();
        $image->move(public_path('uploads/admin'), $fileName);
        $Employee->user->profile_picture = $fileName;
    }
}
