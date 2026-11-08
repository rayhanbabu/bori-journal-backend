<?php
namespace App\Services\StudentService;

use App\Models\Deviceuser;
use App\Models\Enroll;
use App\Models\Mark;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exception;
use App\Models\Department;
use App\Models\Section;

class StudentUpdate
{
    public function handle($request, $school_username, $id)
    {

        DB::beginTransaction();
        try {
            $user_auth = user();
            $roleType = $user_auth->user_role->role_type;
            $enroll = Enroll::findOrFail($id);

            $deviceUser = Deviceuser::query()
                ->where('school_username', $school_username)
                ->where('user_id', $enroll->user_id)
                ->first();

            $validator = validator($request->all(), [
                 'english_name' => 'required',
                 'email' => 'required|unique:users,email,' . $enroll->user_id,
                 'sms_phone' => ['nullable', 'regex:/^01[3-9][0-9]{8}$/'],
                 'profile_picture' => 'nullable|image|mimes:jpeg,png,jpg|max:600',
                 'religion_id' => 'required|integer|exists:religions,id',
                 'gender' => 'required',
                 'roll' => 'required',
                 'sessionyear_id' => 'required|integer|exists:sessionyears,id',
                 'programyear_id' => 'required|integer|exists:programyears,id',
                 'level_id' => 'required|integer|exists:levels,id',
                 'faculty_id' => 'required|integer|exists:faculties,id',
                 'department_id' => 'required|integer|exists:departments,id',
                 'section_id' => 'required|integer|exists:sections,id',
                 'device_user_id' => 'nullable|integer|unique:deviceusers,device_user_id,' . ($deviceUser?->id ?? 'NULL') . ',id,school_username,' . $school_username,
            ]);
            

         if ($validator->fails()) {
             return response()->json([
                 'message' => 'Validation failed',
                 'errors' => $validator->errors(),
              ], 422);
          }

          $check_department=Department::where('school_username', $school_username)
             ->where('id',$request->department_id)
             ->where('faculty_id',$request->faculty_id)->first();

           if(!$check_department){
              return response()->json([
                  'message' => 'Invalid department',
              ], 400);
           }

           $check_section=Section::where('school_username', $school_username)
             ->where('id',$request->section_id)
             ->where('department_id',$request->department_id)->first();

           if(!$check_section){
              return response()->json([
                  'message' => 'Invalid section',
              ], 400);
           }

             $enroll->user->name = $request->english_name;
             $enroll->user->email = $request->email;
             $enroll->user->sms_phone = $request->sms_phone;
            

             $enroll->student->bangla_name = $request->bangla_name;
             $enroll->student->english_name = $request->english_name;
             $enroll->student->gender= $request->gender;
           
             $enroll->student->father_name = $request->father_name;
             $enroll->student->father_name_bangla = $request->father_name_bangla;
             $enroll->student->father_phone = $request->father_phone;
             $enroll->student->mother_name = $request->mother_name;
             $enroll->student->mother_name_bangla = $request->mother_name_bangla;
             $enroll->student->mother_phone = $request->mother_phone;
             $enroll->student->address = $request->address;
             $enroll->student->address_bangla = $request->address_bangla;
             $enroll->student->registration = $request->registration;
             $enroll->student->dob= $request->dob;
             $enroll->student->updated_by = $user_auth->id; 
       
          
             if ($request->hasFile('profile_picture')) {
                 $this->handleProfilePictureUpload($request, $enroll);
              }

             $enroll->roll= $request->roll;

             $canChangeAcademicInfo = in_array($roleType, ['Supperadmin', 'Manager', 'Agent', 'School']);

             if ($roleType === 'Employee') {
                 $canChangeAcademicInfo = (int) ($user_auth->employee?->school_info?->school?->academic_info_change_access) === 1;
             }

             if ($canChangeAcademicInfo) {
                 $enroll->enroll_status = $request->enroll_status;
                 $enroll->student->religion_id = $request->religion_id;
             }

             if (in_array($roleType, ['Supperadmin', 'Manager', 'Agent','School'])) {
  
                if($enroll->sessionyear_id == $request->sessionyear_id  &&
                          $enroll->programyear_id == $request->programyear_id &&
                          $enroll->level_id == $request->level_id &&
                          $enroll->faculty_id == $request->faculty_id &&
                          $enroll->department_id == $request->department_id){

                          $enroll->section_id = $request->section_id;
                          
                          $enroll_group = $request->sessionyear_id."-".$request->programyear_id."-".$request->level_id
                          ."-".$request->faculty_id."-".$request->department_id."-".$request->section_id;
                      
                  }else if($enroll->sessionyear_id == $request->sessionyear_id  &&
                      $enroll->programyear_id == $request->programyear_id ){

                       $mark=Mark::where('enroll_id',$enroll->id)->get();
                        if(count($mark)>0){
                               return response()->json([
                                 'message' => 'Cannot change enrollment details. Marks already assigned to this student current academic Information.',
                               ], 400);
                         }else{
                        $enroll->sessionyear_id = $request->sessionyear_id;
                        $enroll->programyear_id = $request->programyear_id;
                        $enroll->level_id = $request->level_id;
                        $enroll->faculty_id = $request->faculty_id;
                        $enroll->department_id = $request->department_id;
                        $enroll->section_id = $request->section_id;

                        $enroll_group = $request->sessionyear_id."-".$request->programyear_id."-".$request->level_id
                        ."-".$request->faculty_id."-".$request->department_id."-".$request->section_id;

                             }
                     }else{
                        return response()->json([
                            'message' => 'Cannot change enrollment details. Please ensure session year and program year remain the same.',
                        ], 400); 
                     }


               
             }

             $enroll->user->save();
             $enroll->student->save();
             $enroll->save();

            if ($request->filled('device_user_id')) {
                Deviceuser::updateOrCreate(
                    [
                        'school_username' => $school_username,
                        'user_id' => $enroll->user_id,
                        'user_type' => 'Student',
                    ],
                    [
                        'device_user_id' => (int) $request->device_user_id,
                    ]
                );
            } elseif ($deviceUser) {
                $deviceUser->delete();
            }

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

   
    private function handleProfilePictureUpload($request, $enroll)
    {
        $path = public_path('uploads/admin') . '/' . $enroll->user->profile_picture;
        if ($enroll->user->profile_picture && File::exists($path)) {
            File::delete($path);
        }
        $image = $request->file('profile_picture');
        $fileName = 'profile_picture' . rand() . '.' . $image->getClientOriginalExtension();
        $image->move(public_path('uploads/admin'), $fileName);
        $enroll->user->profile_picture = $fileName;
    }

}
