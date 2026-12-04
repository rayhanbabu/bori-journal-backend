<?php
namespace App\Services\SchoolAdminService;

use App\Models\School;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SchoolAdminUpdate
{
    public function handle($request, $id)
    {

        DB::beginTransaction();
        try {

            $school = School::findOrFail($id);

            $validator = validator($request->all(), [
                 'english_name' => 'required',
                 'bangla_name' => 'required',
                 'email' => 'required|unique:users,email,' . $school->user_id,
                 'phone' => 'required|unique:users,phone,' . $school->user_id,
                 'eiin' => 'required|unique:schools,eiin,' . $school->id,
                 'full_address' => 'required',
                 'short_address' => 'required',
                 'profile_picture' => 'nullable|image|mimes:jpeg,png,jpg|max:600',
                 'convert_mark_access' => 'nullable|in:Yes,No',
                 'combined_result_access' => 'nullable|in:Yes,No',
                 'payroll_access' => 'nullable|in:Yes,No',
                 'attendance_time' => 'nullable|in:Software,Machine',
                 // Volume / issue must belong to this school
                 'current_volume_id' => [
                     'nullable', 'integer',
                     Rule::exists('volumes', 'id')->where('school_username', $school->school_username),
                 ],
                 'current_issue_id' => [
                     'nullable', 'integer',
                     Rule::exists('issues', 'id')->where('school_username', $school->school_username),
                 ],
                 'issn' => 'nullable|string|max:50',
                 'doi' => 'nullable|string|max:255',
                 'deadline' => 'nullable|date',
                 'application_status' => 'nullable|in:Open,Closed',
            ]);


         if ($validator->fails()) {
             return response()->json([
                 'message' => 'Validation failed',
                 'errors' => $validator->errors(),
              ], 422);
          }


            $school->user->name = $request->english_name;
            $school->user->email = $request->email;
            $school->user->phone = $request->phone;

            $school->bangla_name = $request->bangla_name;
            $school->english_name = $request->english_name;
            $school->full_address = $request->full_address;
            $school->short_address = $request->short_address;
            $school->bangla_address = $request->bangla_address;
            $school->eiin = $request->eiin;

            $school->current_volume_id = $request->current_volume_id;
            $school->current_issue_id = $request->current_issue_id;
            $school->issn = $request->issn;
            $school->doi = $request->doi;
            $school->deadline = $request->deadline;
            $school->application_status = $request->application_status ?? $school->application_status;

            $school->convert_mark_access = $request->convert_mark_access;
            $school->combined_result_access = $request->combined_result_access;
            $school->payroll_access = $request->payroll_access;
            $school->attendance_time = $request->attendance_time ?? $school->attendance_time;


            if ($request->hasFile('profile_picture')) {
                $this->handleProfilePictureUpload($request, $school);
            }

            $school->user->save();
            $school->save();

            DB::commit();

            return response()->json([
                'message' => 'school updated successfully',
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


    private function handleProfilePictureUpload($request, $school)
    {
        $path = public_path('uploads/admin') . '/' . $school->user->profile_picture;
        if ($school->user->profile_picture && File::exists($path)) {
            File::delete($path);
        }
        $image = $request->file('profile_picture');
        $fileName = 'profile_picture' . rand() . '.' . $image->getClientOriginalExtension();
        $image->move(public_path('uploads/admin'), $fileName);
        $school->user->profile_picture = $fileName;
    }

}
