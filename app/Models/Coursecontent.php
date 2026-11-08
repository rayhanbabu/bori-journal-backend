<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Coursecontent extends Model
{
    use HasFactory;

        protected $fillable = [
            'course_id',
            'content_type',
            'serial',
        ];

        public function course()
        {
            return $this->belongsTo(Course::class, 'course_id');
        }
}
