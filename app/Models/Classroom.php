<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Classroom extends Model
{
    use HasFactory;


    protected $fillable = [
        'school_username',
        'sessionyear_id',
        'programyear_id',
        'level_id',
        'faculty_id',
        'department_id',
        'section_id',
        'subject_id',
        'category_type',
        'content_type',
        'title',
        'description',
        'link',
        'image',
    ];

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


     public function subject()
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }


     public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

     public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
     
}
