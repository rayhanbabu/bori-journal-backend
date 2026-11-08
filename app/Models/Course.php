<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_username',
        'course_name',
        'coursecategory_id',
        'instructor_id',
        'course_status',
        'image',
    ];

    public function coursecategory()
    {
        return $this->belongsTo(Coursecategory::class, 'coursecategory_id');
    }
    

    public function instructor()
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

     public function coursecontent()
    {
        return $this->hasMany(Coursecontent::class, 'course_id');
    }
        
     
}
