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
            $Employee = Employee::findOrFail($id);

            $validator = validator($request->all(), [
                 'english_name' => 'required',
                 'bangla_name' => 'required|string',
                 'email' => 'required|unique:users,email,' . $Employee->user_id,
                 'phone' => 'required|unique:users,phone,' . $Employee->user_id,
                 'profile_picture' => 'nullable|image|mimes:jpeg,png,jpg|max:600',
                 'document' => 'nullable|file|mimes:pdf|max:5120',
                 'designation_id' => 'required|integer|exists:designations,id',
                 'gender' => 'nullable|in:Male,Female,Other',
                 'relationship' => 'nullable|in:Married,Unmarried',
                 'blood_group' => 'nullable|in:A+,A-,B+,B-,AB+,AB-,O+,O-',
                 'joining_date' => 'nullable|date',
                 'dob' => 'nullable|date',
                 'biography' => 'nullable|string',
                 'biography_bn' => 'nullable|string',
            ]);


         if ($validator->fails()) {
             return response()->json([
                 'message' => 'Validation failed',
                 'errors' => $validator->errors(),
              ], 422);
          }

             $Employee->user->name = $request->english_name;
             $Employee->user->email = $request->email;
             $Employee->user->phone = $request->phone;

             $Employee->designation_id = $request->designation_id;
             $Employee->bangla_name = $request->bangla_name;
             $Employee->english_name = $request->english_name;
             $Employee->gender = $request->gender ?? $Employee->gender;
             $Employee->relationship = $request->relationship ?? $Employee->relationship;
             $Employee->blood_group = $request->blood_group ?? $Employee->blood_group;
             $Employee->joining_date = $request->joining_date;
             $Employee->index_number = $request->index_number;
             $Employee->tin_number = $request->tin_number;
             $Employee->dob = $request->dob;
             $Employee->father_name = $request->father_name;
             $Employee->mother_name = $request->mother_name;
             $Employee->spouse_name = $request->spouse_name;
             $Employee->present_address = $request->present_address;
             $Employee->permanent_address = $request->permanent_address;
             $Employee->biography = $request->biography;
             $Employee->biography_bn = $request->biography_bn;

             $Employee->account_name = $request->account_name;
             $Employee->account_number = $request->account_number;
             $Employee->bank_name = $request->bank_name;
             $Employee->branch_name = $request->branch_name;
             $Employee->swift_code = $request->swift_code;
             $Employee->routing_number = $request->routing_number;

             $Employee->updated_by = $user_auth->id;

             if ($request->hasFile('profile_picture')) {
                 $this->handleProfilePictureUpload($request, $Employee);
              }

             if ($request->hasFile('document')) {
                 $this->handleDocumentUpload($request, $Employee);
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

    private function handleDocumentUpload($request, $Employee)
    {
        $path = public_path('uploads/admin') . '/' . $Employee->document;
        if ($Employee->document && File::exists($path)) {
            File::delete($path);
        }
        $file = $request->file('document');
        $fileName = 'document' . rand() . '.' . $file->getClientOriginalExtension();
        $file->move(public_path('uploads/admin'), $fileName);
        $Employee->document = $fileName;
    }
}
