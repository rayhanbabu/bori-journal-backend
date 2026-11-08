<?php

namespace App\Services\StudentService;

use App\Models\Deviceuser;
use App\Models\Student;
use App\Models\User;
use App\Models\School;
use App\Models\User_role;
use App\Models\Enroll;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Exception;
use Illuminate\Validation\Rule;

class StudentAdd
{
    public function handle(Request $request)
    {
        DB::beginTransaction();
         try {

              $user_auth = user();
           
              $validator = validator($request->all(), [
                 'english_name' => 'required',
                 'sms_phone' => ['nullable', 'regex:/^01[3-9][0-9]{8}$/'],
                 'password' => 'required|regex:/^[a-zA-Z\d]*$/|min:6',
                 'profile_picture' => 'image|mimes:jpeg,png,jpg|max:600',
                 'religion_id' => 'required|integer|exists:religions,id',
                 'gender' => 'required',
                 'roll' => 'required',
                 'sessionyear_id' => 'required|integer|exists:sessionyears,id',
                 'programyear_id' => 'required|integer|exists:programyears,id',
                 'level_id' => 'required|integer|exists:levels,id',
                 'faculty_id' => 'required|integer|exists:faculties,id',
                 'department_id' => 'required|integer|exists:departments,id',
                 'section_id' => 'required|integer|exists:sections,id', 
                 'device_user_id' => 'nullable|integer|unique:deviceusers,device_user_id,NULL,id,school_username,' . $request->school_username,
            ]);

            if($validator->fails()) {
                return response()->json([
                     'message' => 'Validation failed',
                     'errors' => $validator->errors(),
                 ], 422);
             }

     
                $number=User::where('first_phone','011')->max('last_phone') + 1;
                $phone = '011'.$number;
             

              $username = $request->school_username . $phone;

             if($request->email){
                $validator = validator($request->all(), [
                   'email' => 'required|email|unique:users,email',
                ]);
                if($validator->fails()) {
                     return response()->json([
                          'message' => 'Validation failed',
                          'errors' => $validator->errors(),
                      ], 422);
                   }
                  $email = $request->email;    
            }else{
                  $email = $phone."@gmail.com";
              }


            $user = new User();
            $user->name = $request->english_name;
            $user->email = $email;
            $user->phone = $phone;
            $user->password = bcrypt($request->password);
            $user->username = $username;
            $user->first_phone = substr($phone, 0, 3);
            $user->last_phone = substr($phone, 3);
            $user->sms_phone = $request->sms_phone;

            if ($request->hasfile('profile_picture')) {
                $user->profile_picture = $this->uploadFile($request->file('profile_picture'), 'profile_picture');
            }

            $user->save();

            User_role::create([
                'user_id' => $user->id,
                'role_type' => 'Student',
                'created_by' => $user_auth->id,
            ]);

            $student = new Student();
            $student->user_id = $user->id;
            $student->school_username = $request->school_username;
            $student->bangla_name = $request->bangla_name;
            $student->english_name = $request->english_name;
            $student->gender= $request->gender;
            $student->religion_id = $request->religion_id;
            $student->father_name = $request->father_name;
            $student->father_name_bangla = $request->father_name_bangla;
            $student->father_phone = $request->father_phone;
            $student->mother_name = $request->mother_name;
            $student->mother_name_bangla = $request->mother_name_bangla;
            $student->mother_phone = $request->mother_phone;
            $student->address = $request->address;
            $student->address_bangla = $request->address_bangla;
            $student->registration = $request->registration;
            $student->dob= $request->dob;
            $student->created_by = $user_auth->id; 
            $student->save();

            if ($request->filled('device_user_id')) {
                Deviceuser::create([
                    'school_username' => $request->school_username,
                    'device_user_id' => (int) $request->device_user_id,
                    'user_type' => 'Student',
                    'user_id' => $user->id,
                ]);
            }

            $enroll_group = $request->sessionyear_id."-".$request->programyear_id."-".$request->level_id
                 ."-".$request->faculty_id."-".$request->department_id."-".$request->section_id;

            $enroll = new Enroll();
            $enroll->student_id = $student->id;
            $enroll->user_id = $user->id;
            $enroll->school_username = $request->school_username;
            $enroll->sessionyear_id = $request->sessionyear_id;
            $enroll->programyear_id = $request->programyear_id;
            $enroll->level_id = $request->level_id;
            $enroll->faculty_id = $request->faculty_id;
            $enroll->department_id = $request->department_id;
            $enroll->section_id = $request->section_id;
            $enroll->roll = $request->roll;
            $enroll->enroll_group = $enroll_group;
            $enroll->enroll_status = 1;
            $enroll->created_by = $user_auth->id;
            $enroll->created_type = "Student";
            $enroll->save();


            DB::commit();

            return response()->json([
                   'message' => 'Data added successfully',
                   'phone' => $phone,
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
