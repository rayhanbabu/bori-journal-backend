<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Combinedresult extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_username',
        'enroll_id',
        'total_subject',
        'gpa_calculation_subject',
        'total_subject_pass',
        'result_status',
        'total_mark',
        'combined_total_mark',
        'calculation_total_mark',
        'gpa_total_without_additional',
        'gpa_additional_subject',
        'gpa_additional',
        'calculation_total_gpa',
        'calculation_gpa',
        'gpa',
        'grade',
        'total_class',
        'present_class',
        'absent_class',
        'percent_class',
        'merit_position',
        'class_merit_position',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'id' => 'integer',
        'enroll_id' => 'integer',
        'total_subject' => 'integer',
        'gpa_calculation_subject' => 'integer',
        'total_subject_pass' => 'integer',
        'result_status' => 'integer',
        'total_mark' => 'double:2',
        'combined_total_mark' => 'double:2',
        'calculation_total_mark' => 'double:2',
        'gpa_total_without_additional' => 'double:2',
        'gpa_additional_subject' => 'double:2',
        'gpa_additional' => 'double:2',
        'calculation_total_gpa' => 'double:2',
        'calculation_gpa' => 'double:2',
        'gpa' => 'double:2',
        'total_class' => 'integer',
        'present_class' => 'integer',
        'absent_class' => 'integer',
        'percent_class' => 'integer',
        'merit_position' => 'integer',
        'class_merit_position' => 'integer',
        'created_by' => 'integer',
        'updated_by' => 'integer',
    ];

    public function enroll()
    {
        return $this->belongsTo(Enroll::class);
    }

    public function student()
    {
        return $this->hasOneThrough(Student::class, Enroll::class, 'id', 'id', 'enroll_id', 'student_id');
    }
}
