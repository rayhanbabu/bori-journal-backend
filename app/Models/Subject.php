<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Subject extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_id',
        'subject_name',
        'subject_code',
        'level_id',
        'faculty_id',
        'department_id',
        'section_id',
        'session_id',
        'programyear_id',
    ];

      protected $casts = [
        'id' => 'integer',
        'user_id'=>'integer',
        'sessionyear_id'=>'integer',
        'programyear_id'=>'integer',
        'level_id'=>'integer',
        'faculty_id'=>'integer',
        'department_id' => 'integer',
        'section_id'=>'integer',
        'gpa_calculation'=>'integer',
        'serial'=>'integer',
        'input_number1'=>'integer',
        'input_number2'=>'integer',
        'input_number3'=>'integer',
        'input_number4'=>'integer',
        'input_number5'=>'integer',
        'total_number'=>'integer',
        'convert_number1'=>'integer',
        'convert_number2'=>'integer',
        'convert_number3'=>'integer',
        'convert_number4'=>'integer',
        'convert_number5'=>'integer',
        'pass_number1'=>'integer',
        'pass_number2'=>'integer',
        'pass_number3'=>'integer',
        'pass_number4'=>'integer',
        'pass_number5'=>'integer',
        'religion_id '=>'integer',
        'combined_subject_id'=>'integer',
        'combined_pass_number1' => 'array',
        'combined_pass_number2' => 'array',
        'combined_pass_number3' => 'array',
        'combined_pass_number4' => 'array',
        'combined_pass_number5' => 'array',
        'created_by'=>'integer',
        'updated_by'=>'integer',
      ];


    public function level()
    {
        return $this->belongsTo(Level::class, 'level_id');
    }

      public function combined_subject()
    {
        return $this->belongsTo(Subject::class, 'combined_subject_id');
    }
}


