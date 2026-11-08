<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Testimonial extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_username',
        'name',
        'father_name',
        'mother_name',
        'address',
        'date_of_birth',
        'group_name',
        'session_name',
        'year',
        'board_name',
        'registration',
        'roll',
        'gpa',
        'grade',
        'status',
        'created_by',
        'updated_by',
    ];
}
