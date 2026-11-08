<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Mark extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_username',
        'enroll_id',
        'exam_id',
        'subject_id',
        'created_by',
        'final_submit_status',
        'final_submited_by',
        'final_submited_at',
        'combined_result_status',
        'mark_group',
        'level1_mark',
        'level2_mark',
        'level3_mark',
        'level4_mark',
        'level5_mark',
        'convert_level1_mark',
        'convert_level2_mark',
        'convert_level3_mark',
        'convert_level4_mark',
        'convert_level5_mark',
        'total',
        'sub_total',
        'gpa',
        'grade',
    ];


        protected $casts = [
            'id'=>'integer',
            'subject_id'=>'integer',
            'enroll_id'=>'integer',
            'exam_id'=>'integer',
            'level1_mark' => 'double:2',
            'level2_mark'=>'double:2',
            'level3_mark'=>'double:2',
            'level4_mark'=>'double:2',
            'level5_mark'=>'double:2',
            'convert_level1_mark' => 'double:2',
            'convert_level2_mark' => 'double:2',
            'convert_level3_mark' => 'double:2',
            'convert_level4_mark' => 'double:2',
            'convert_level5_mark' => 'double:2',
            'sub_total'=>'double:2',
            'total'=>'double:2',
            'gpa'=>'double:2',
            'attendance_status'=>'integer',
            'attendance_by'=>'integer',
        'final_submit_status'=>'integer',
        'final_submited_by'=>'integer',
        'final_submited_at' => 'datetime',
        'teacher_submited_by'=>'integer',
        'teacher_submit_status'=>'integer',
        'check_status'=>'integer',
            'checked_by'=>'integer',
            'combined_result_status'=>'integer',
            'created_by'=>'integer',
            'updated_by'=>'integer',
            'total_subject'=>'integer',
            'total_pass'=>'integer',
            'total_attendance'=>'integer',
           

            'gpa_calculation_subject'=>'integer',
            'total_subject_pass'=>'integer',
            'result_status'=>'integer',
            'total_mark'=>'integer',
            'combined_total_mark'=>'integer',
            'calculation_total_mark'=>'integer',

            'gpa_total_without_additional'=>'double:2',
            'gpa_additional_subject'=>'double:2',
            'gpa_additional'=>'double:2',
            'calculation_total_gpa'=>'double:2',
            'calculation_gpa'=>'double:2',
            'merit_position'=>'integer',

            'result_publish_status'=>'integer',
       ];


    public function enroll()
    {
        return $this->belongsTo(Enroll::class);
    }

      public function exam()
    {
        return $this->belongsTo(Exam::class);
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function teacher_submited_by()
    {
        return $this->belongsTo(User::class, 'teacher_submited_by');
    }

    public function final_submited_by()
    {
        return $this->belongsTo(User::class, 'final_submited_by');
    }


    public function student()
    {
        return $this->hasOneThrough(Student::class, Enroll::class, 'id', 'id', 'enroll_id', 'student_id');
    }

}
