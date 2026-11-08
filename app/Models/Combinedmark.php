<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Combinedmark extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_username',
        'enroll_id',
        'subject_id',
        'level1_mark',
        'level2_mark',
        'level3_mark',
        'level4_mark',
        'level5_mark',
        'sub_total',
        'total',
        'highest_mark',
        'gpa',
        'additional_gpa',
        'grade',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'id' => 'integer',
        'subject_id' => 'integer',
        'enroll_id' => 'integer',
        'level1_mark' => 'double:2',
        'level2_mark' => 'double:2',
        'level3_mark' => 'double:2',
        'level4_mark' => 'double:2',
        'level5_mark' => 'double:2',
        'sub_total' => 'double:2',
        'total' => 'double:2',
        'highest_mark' => 'double:2',
        'gpa' => 'double:2',
        'additional_gpa' => 'double:2',
        'created_by' => 'integer',
        'updated_by' => 'integer',
    ];

    public function enroll()
    {
        return $this->belongsTo(Enroll::class);
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function student()
    {
        return $this->hasOneThrough(Student::class, Enroll::class, 'id', 'id', 'enroll_id', 'student_id');
    }
}
