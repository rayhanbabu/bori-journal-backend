<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Gradeinterval extends Model
{
    use HasFactory;

    protected $casts = [
        'id' => 'integer',
        'start' => 'double:2',
        'end' => 'double:2',
        'gpa' => 'double:2',
        'gparange' => 'double:2',
        'created_by' => 'integer',
        'updated_by' => 'integer',
    ];
}
