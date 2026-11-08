<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Smsgroup extends Model
{
    use HasFactory;

    protected $guarded = []; 

    public function school()
    {
        return $this->belongsTo(School::class, 'school_username', 'school_username');
    }

    public function sessionyear()
    {
        return $this->belongsTo(Sessionyear::class, 'sessionyear_id', 'id');
    }
    
    public function programyear()
    {
        return $this->belongsTo(Programyear::class, 'programyear_id', 'id');
    }

    public function level()
    {
        return $this->belongsTo(Level::class, 'level_id', 'id');
    }

    public function faculty()
    {
        return $this->belongsTo(Faculty::class, 'faculty_id', 'id');
    }

    public function department()
    {
        return $this->belongsTo(Department::class, 'department_id', 'id');
    }

    public function section()
    {
        return $this->belongsTo(Section::class, 'section_id', 'id');
    }

    public function created_by()
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }

    public function updated_by()
    {
        return $this->belongsTo(User::class, 'updated_by', 'id');
    }
}
