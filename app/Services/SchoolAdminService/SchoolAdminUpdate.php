<?php
namespace App\Services\SchoolAdminService;

use App\Models\School;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exception;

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
                 'agent_user_id' => 'nullable|exists:users,id',
                 'expired_date' => 'nullable|date',
                 'roster_access' => 'nullable|in:Single,Both',
                 'convert_mark_access' => 'nullable|in:Yes,No',
                 'combined_result_access' => 'nullable|in:Yes,No',
                 'payroll_access' => 'nullable|in:Yes,No',
                 'attendance_time' => 'nullable|in:Software,Machine',
                 'combined_pass_number_access' => 'nullable|in:Yes,No',
                 'organization_type' => 'nullable|in:Edu,Hr',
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
            $school->eiin = $request->eiin;
            $school->agent_user_id = $request->agent_user_id ;
           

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


            $school->sms_access = $request->sms_access;
            $school->attendance_sms_text = $request->attendance_sms_text;
            $school->marksheet_signature_show = $request->marksheet_signature_show;
            $school->marksheet_attendance_show = $request->marksheet_attendance_show;

            $school->section_merit_label= $request->section_merit_label;
            $school->section_merit_status= $request->section_merit_status;
            $school->class_merit_label= $request->class_merit_label;
            $school->class_merit_status= $request->class_merit_status;

            $school->language_type= $request->language_type;
            $school->web_gpa_page_status= $request->web_gpa_page_status;

             $school->classroom_access = $request->classroom_access;
             $school->contactus_access= $request->contactus_access;
             $school->library_access = $request->library_access;

             $school->table_row_delete_access = $request->table_row_delete_access;
             $school->academic_info_change_access = $request->academic_info_change_access;

             $school->course_access = $request->course_access;
             $school->alumni_access = $request->alumni_access;


             $school->designation1 = $request->designation1;
             $school->designation2 = $request->designation2;

             $school->admin_url = $request->admin_url;
             $school->sms_cost = $request->sms_cost;
             $school->roster_access = $request->roster_access;
             $school->convert_mark_access = $request->convert_mark_access;
             $school->combined_result_access = $request->combined_result_access;
             $school->payroll_access = $request->payroll_access;
             $school->attendance_time = $request->attendance_time ?? $school->attendance_time;
             $school->combined_pass_number_access = $request->combined_pass_number_access;
             $school->organization_type = $request->organization_type;
             $school->fill_input_access = $request->fill_input_access;

             $school->attendance_cornjob_status = $request->attendance_cornjob_status;
             $school->attendance_employee_cornjob_status = $request->attendance_employee_cornjob_status;


             $school->employee_attedance_access = $request->employee_attedance_access;
             $school->permission_access = $request->permission_access;
             $school->attendance_sms_access = $request->attendance_sms_access;
             $school->marksheet_guardian_show = $request->marksheet_guardian_show;
             $school->student_biometric_access = $request->student_biometric_access;


            if ($request->hasFile('profile_picture')) {
                $this->handleProfilePictureUpload($request, $school);
            }

               if ($request->hasFile('headteacher_signature')) {
                $this->handleHeadteacherSignatureUpload($request, $school);
            }

              if ($request->hasFile('admitcard_image')) {
                $this->handleAdmitCardImageUpload($request, $school);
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


       private function handleHeadteacherSignatureUpload($request, $school)
    {
        $path = public_path('uploads/admin') . '/' . $school->headteacher_signature;
        if ($school->headteacher_signature && File::exists($path)) {
            File::delete($path);
        }
        $image = $request->file('headteacher_signature');
        $fileName = 'headteacher_signature' . rand() . '.' . $image->getClientOriginalExtension();
        $image->move(public_path('uploads/admin'), $fileName);
        $school->headteacher_signature = $fileName;
    }


         private function handleAdmitCardImageUpload($request, $school)
     {
          $path = public_path('uploads/admin') . '/' . $school->admitcard_image;
          if ($school->admitcard_image && File::exists($path)) {
                File::delete($path);
          }
          $image = $request->file('admitcard_image');
          $fileName = 'admitcard_image' . rand() . '.' . $image->getClientOriginalExtension();
          $image->move(public_path('uploads/admin'), $fileName);
          $school->admitcard_image = $fileName;
     }

}
