<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Markprocess extends Model
{
    use HasFactory;

    protected $casts = [
        'id' => 'integer',
        'programyear_id' => 'integer',
        'level_id' => 'integer',
        'faculty_id' => 'integer',
        'department_id' => 'integer',
        'mark_convert_status' => 'integer',
        'mark_convert_percent' => 'integer',
        'teacher_submit_status' => 'integer',
        'teacher_resubmit_time_interval' => 'integer',
        'is_full_submit_marksheet_show' => 'integer',
        'created_by' => 'integer',
        'updated_by' => 'integer',
    ];

    public function programyear()
    {
        return $this->belongsTo(Programyear::class, 'programyear_id');
    }

    public function level()
    {
        return $this->belongsTo(Level::class, 'level_id');
    }

    public function faculty()
    {
        return $this->belongsTo(Faculty::class, 'faculty_id');
    }

    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id');
    }
}
