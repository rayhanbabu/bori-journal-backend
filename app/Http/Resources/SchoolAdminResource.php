<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SchoolAdminResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'profile_picture' => $this->user->profile_picture,
            'agent_info' => $this->whenLoaded('schoolassigns', function () {
                return $this->schoolassigns->map(function ($assign) {
                    return [
                        'id' => $assign->id,
                        'agent_id' => $assign->agent_id,
                        'agent_user_id' => $assign->user_id,
                        'agent_name' => $assign->user?->name,
                        'agent_username' => $assign->user?->username,
                        'assign_status' => $assign->assign_status,
                    ];
                })->values();
            }),
            'email' => $this->user->email,
            'phone' => $this->user->phone,
            'username' => $this->user->username,
            'status' => $this->user->status,
            'user_id' => $this->user_id,
            'english_name' => $this->english_name,
            'bangla_name' => $this->bangla_name,
            'short_address' => $this->short_address,
            'full_address' => $this->full_address,
            'eiin' => $this->eiin,
            'total_sms' => $this->total_sms,
            'available_sms' => $this->available_sms,
            'bangla_address' => $this->bangla_address,
            'office_time' => $this->office_time,
            'map_link' => $this->map_link,
            'domain_name' => $this->domain_name,
            'expired_date' => $this->expired_date,
            'remark' => $this->remark,
            'student_access' => $this->student_access,
            'employee_access' => $this->employee_access,
            'setting_access' => $this->setting_access,
            'attendance_access' => $this->attendance_access,
            'institution_finance_access' => $this->institution_finance_access,
            'student_fee_access' => $this->student_fee_access,
            'result_access' => $this->result_access,
            'website_access' => $this->website_access,
            'payment_online_access' => $this->payment_online_access,
            'payment_cash_access' => $this->payment_cash_access,
            'payment_bank_access' => $this->payment_bank_access,
            'attendance_subject' => $this->attendance_subject,
            'attendance_update_day' => $this->attendance_update_day,
            'student_login_access' => $this->student_login_access,
            'employee_login_access' => $this->employee_login_access,
            'counter_name1' => $this->counter_name1,
            'counter1' => $this->counter1,
            'counter_name2' => $this->counter_name2,
            'counter2' => $this->counter2,
            'counter_name3' => $this->counter_name3,
            'counter3' => $this->counter3,
            'counter_name4' => $this->counter_name4,
            'counter4' => $this->counter4,
            'current_sessionyear_id' => $this->current_sessionyear_id,
            'current_programyear_id' => $this->current_programyear_id,
            'headteacher_signature' => $this->headteacher_signature,
            'sms_access' => $this->sms_access,
            'attendance_sms_text' => $this->attendance_sms_text,
            'marksheet_signature_show' => $this->marksheet_signature_show,
            'marksheet_attendance_show' => $this->marksheet_attendance_show,
            'admitcard_image' => $this->admitcard_image,
            'section_merit_label'=> $this->section_merit_label,
            'section_merit_status'=> $this->section_merit_status,
            'class_merit_label'=> $this->class_merit_label,
            'class_merit_status'=> $this->class_merit_status,
            'language_type'=> $this->language_type,
            'web_gpa_page_status'=> $this->web_gpa_page_status,
                'classroom_access' => $this->classroom_access,
                'contactus_access' => $this->contactus_access,
                'library_access' => $this->library_access,
                'table_row_delete_access' => $this->table_row_delete_access,
                'academic_info_change_access' => $this->academic_info_change_access,
                'course_access' => $this->course_access,
                'alumni_access' => $this->alumni_access,
                'mark_convert_status' => $this->mark_convert_status,
                'mark_convert_percent' => $this->mark_convert_percent,
                'designation1' => $this->designation1,
                'designation2' => $this->designation2,
                'admin_url' => $this->admin_url,
                'sms_cost' => $this->sms_cost,
                'roster_access' => $this->roster_access,
                'convert_mark_access' => $this->convert_mark_access,
                'combined_result_access' => $this->combined_result_access,
                'payroll_access' => $this->payroll_access,
                'attendance_time' => $this->attendance_time,
                'combined_pass_number_access' => $this->combined_pass_number_access,
                'organization_type' => $this->organization_type,
                'fill_input_access' => $this->fill_input_access,
                'attendance_cornjob_status' => $this->attendance_cornjob_status,
                'attendance_employee_cornjob_status' => $this->attendance_employee_cornjob_status,
                'employee_attedance_access' => $this->employee_attedance_access,
                'permission_access' => $this->permission_access,
                'attendance_sms_access' => $this->attendance_sms_access,
                'student_biometric_access' => $this->student_biometric_access,
                'marksheet_guardian_show' => $this->marksheet_guardian_show,
                'created_at' => $this->created_at->format('Y-m-d H:i:s'),
        ];
    }
}
