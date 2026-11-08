<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Studentshift extends Model
{
    use HasFactory;

    protected $casts = [
        'id' => 'integer',
        'shift_id' => 'integer',
        'sessionyear_id' => 'integer',
        'programyear_id' => 'integer',
        'level_id' => 'integer',
        'faculty_id' => 'integer',
        'department_id' => 'integer',
        'section_id' => 'integer',
        'studentshift_status' => 'integer',
        'effective_from_date' => 'date:Y-m-d',
        'effective_to_date' => 'date:Y-m-d',
        'created_by' => 'integer',
        'updated_by' => 'integer',
    ];

    public function shift()
    {
        return $this->belongsTo(Shift::class, 'shift_id');
    }

    public function sessionyear()
    {
        return $this->belongsTo(Sessionyear::class, 'sessionyear_id');
    }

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

    public function section()
    {
        return $this->belongsTo(Section::class, 'section_id');
    }
}
