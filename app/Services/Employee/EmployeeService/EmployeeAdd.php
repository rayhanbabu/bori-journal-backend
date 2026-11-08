<?php

namespace App\Services\Employee\EmployeeService;

use App\Models\Deviceuser;
use App\Models\Employee;
use App\Models\User;
use App\Models\User_role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Exception;
use Illuminate\Validation\Rule;

class EmployeeAdd
{
    public function handle(Request $request)
    {
        DB::beginTransaction();
         try {

            $user_auth = user();
            $noSpace = str_replace(' ', '', $request->english_name);
            $username = substr($noSpace, 0, 10).$request->phone;

              $validator = validator($request->all(), [
                 'english_name' => 'required',
                 'bangla_name' => 'nullable|string',
                 'phone' => 'required|unique:users,phone',
                 'email' => 'email|unique:users,email',
                 'password' => 'required|string|min:6',
                 'profile_picture' => 'nullable|image|mimes:jpeg,png,jpg|max:600',
                 'document' => 'nullable|file|mimes:pdf|max:5120',
                 'religion_id' => 'nullable|integer|exists:religions,id',                
                 'gender' => 'nullable|string',
                 'workplace_id' => 'nullable|integer|exists:workplaces,id',
                 'unit_id' => 'nullable|integer|exists:units,id',
                 'subunit_id' => 'nullable|integer|exists:subunits,id',
                 'designation_id' => 'nullable|integer|exists:designations,id',
                 'leavepolicy_id' => 'nullable|integer|exists:leavepolicies,id',
                 'shift_id' => 'nullable|integer|exists:shifts,id',
                 'device_user_id' => 'nullable|integer|unique:deviceusers,device_user_id,NULL,id,school_username,' . $request->school_username,
                 'serial' => 'nullable|integer|unique:employees,serial,NULL,id,school_username,' . $request->school_username,
                     
            ]);

            if($validator->fails()) {
                return response()->json([
                     'message' => 'Validation failed',
                     'errors' => $validator->errors(),
                 ], 422);
             }

           
         

            $user = new User();
            $user->name = $request->english_name;
            $user->email = $request->email;
            $user->phone = $request->phone;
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
            $Employee->bangla_name = $request->bangla_name;
            $Employee->english_name = $request->english_name;
            $Employee->gender= $request->gender;
            $Employee->religion_id = $request->religion_id;
            $Employee->relationship = $request->relationship;
            $Employee->blood_group = $request->blood_group;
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

            if ($request->hasFile('document')) {
                $Employee->document = $this->uploadFile($request->file('document'), 'document');
            }

            $Employee->workplace_id = $request->workplace_id;
            $Employee->unit_id = $request->unit_id;
            $Employee->subunit_id = $request->subunit_id;
            $Employee->designation_id = $request->designation_id;
            $Employee->leavepolicy_id = $request->leavepolicy_id;
            $Employee->shiftgroup_id = $request->shiftgroup_id;

            $Employee->account_name = $request->account_name;
            $Employee->account_number = $request->account_number;
            $Employee->bank_name = $request->bank_name;
            $Employee->branch_name = $request->branch_name;
            $Employee->swift_code = $request->swift_code;
            $Employee->routing_number = $request->routing_number;

            $Employee->employee_type = $request->employee_type;

            $Employee->serial = $request->serial;

            $Employee->created_by = $user_auth->id; 
            $Employee->save();

            if ($request->filled('device_user_id')) {
                Deviceuser::create([
                    'school_username' => $request->school_username,
                    'device_user_id' => (int) $request->device_user_id,
                    'user_type' => 'Employee',
                    'user_id' => $user->id,
                ]);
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

    private function uploadFile($file, $prefix)
    {
        $fileName = $prefix . rand() . '.' . $file->getClientOriginalExtension();
        $file->move(public_path('uploads/admin'), $fileName);
        return $fileName;
    }
 

  }
