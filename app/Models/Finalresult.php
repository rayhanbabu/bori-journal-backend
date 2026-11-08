<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Finalresult extends Model
{
    use HasFactory;

    protected $fillable = [
    'id', 'school_username', 'enroll_id', 'finalresult_group', 'exam_id',
    'total_subject', 'gpa_calculation_subject', 'total_subject_pass',
    'total_attendance', 'result_status', 'merit_position', 'total_mark',
    'combined_total_mark', 'calculation_total_mark', 'gpa_total_without_additional',
    'gpa_additional_subject', 'gpa_additional', 'calculation_total_gpa',
    'calculation_gpa', 'gpa', 'grade', 'created_at', 'updated_at','class_merit_position','roll',
     'total_class', 'absent_class', 'present_class',
];

    protected $hidden = [
        'created_at',
        'updated_at',
    ];

  


        protected $casts = [
           'updated_at' => 'datetime',
           'total_pass'=> 'integer',
           'total_students'=> 'integer',
           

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
            'gpa'=>'double:2',
            'class_merit_position'=>'integer',
            'total_class'=>'integer',
            'absent_class'=>'integer',
            'present_class'=>'integer'
       ];



     public function enroll()
    {
        return $this->belongsTo(Enroll::class);
    }

      public function exam()
    {
        return $this->belongsTo(Exam::class);
    }


     public function student()
    {
        return $this->hasOneThrough(Student::class, Enroll::class, 'id', 'id', 'enroll_id', 'student_id');
    }


}
