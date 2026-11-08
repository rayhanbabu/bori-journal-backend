<?php

namespace App\Services\SchoolAdminService;

use App\Models\User;
use App\Models\School;
use App\Models\User_role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Exception;



class SchoolAdminAdd
{
    public function handle(Request $request)
    {
        DB::beginTransaction();
        try {
            $validator = validator($request->all(), [
                'english_name' => 'required',
                'bangla_name' => 'required',
                'email' => 'required|unique:users,email',
                'phone' => 'required|unique:users,phone',
                'eiin' => 'required|unique:schools,eiin',
                'password' => 'required|regex:/^[a-zA-Z\d]*$/|min:6',
                'profile_picture' => 'image|mimes:jpeg,png,jpg|max:600',
                'expired_date' => 'nullable|date',
                'roster_access' => 'nullable|in:Single,Both',
                'convert_mark_access' => 'nullable|in:Yes,No',
                'combined_result_access' => 'nullable|in:Yes,No',
                'payroll_access' => 'nullable|in:Yes,No',
                'attendance_time' => 'nullable|in:Software,Machine',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $noSpace = str_replace(' ', '', $request->english_name);
            $username = substr($noSpace, 0, 14).$request->eiin;

          
            $user_auth = user();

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
                'role_type' => 'School',
                'created_by' => $user_auth->id,
            ]);

            $school = new School();
            $school->user_id = $user->id;
            $school->school_username=$user->username;
            $school->eiin = $request->eiin;
            $school->bangla_name = $request->bangla_name;
            $school->english_name = $request->english_name;
            $school->full_address = $request->full_address;
            $school->short_address = $request->short_address;
            $school->bangla_address = $request->bangla_address;
            $school->office_time = $request->office_time;
            $school->map_link = $request->map_link;
            $school->domain_name = $request->domain_name;
            $school->expired_date = $request->expired_date;
            $school->remark = $request->remark;


            $school->student_access = $request->student_access;
            $school->employee_access = $request->employee_access;
            $school->setting_access = $request->setting_access;
            $school->attendance_access = $request->attendance_access;
            $school->institution_finance_access = $request->institution_finance_access;
            $school->student_fee_access = $request->student_fee_access;
            $school->result_access = $request->result_access;
            $school->website_access = $request->website_access;
            $school->payment_online_access = $request->payment_online_access;
            $school->payment_cash_access = $request->payment_cash_access;
            $school->payment_bank_access = $request->payment_bank_access;
            $school->fill_input_access = $request->fill_input_access;

            $school->attendance_subject = $request->attendance_subject;
            $school->attendance_update_day = $request->attendance_update_day;

            $school->student_login_access = $request->student_login_access;
            $school->employee_login_access = $request->employee_login_access;


                $school->counter_name1 = $request->counter_name1;
                $school->counter1 = $request->counter1;
                $school->counter_name2 = $request->counter_name2;
                $school->counter2 = $request->counter2;
                $school->counter_name3 = $request->counter_name3;
                $school->counter3 = $request->counter3;
                $school->counter_name4 = $request->counter_name4;
                $school->counter4 = $request->counter4;

               

                   $school->section_merit_label= $request->section_merit_label;
                   $school->section_merit_status= $request->section_merit_status;
                   $school->class_merit_label= $request->class_merit_label;
                   $school->class_merit_status= $request->class_merit_status;
                   $school->language_type= $request->language_type;
                   $school->web_gpa_page_status= $request->web_gpa_page_status;

               $school->designation1 = $request->designation1;
               $school->designation2 = $request->designation2;

               $school->admin_url = $request->admin_url;
               $school->sms_cost = $request->sms_cost;
               $school->roster_access = $request->roster_access ;
               $school->convert_mark_access = $request->convert_mark_access ?? 'No';
               $school->combined_result_access = $request->combined_result_access ?? 'No';
               $school->payroll_access = $request->payroll_access ?? 'No';
               $school->attendance_time = $request->attendance_time ?? 'Software';
            
            $school->save();

            DB::commit();

            return response()->json([
                  'message' => 'School added successfully',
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
