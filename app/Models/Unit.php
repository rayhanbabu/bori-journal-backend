<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Unit extends Model
{
    use HasFactory;

    protected $casts = [
        'id' => 'integer',
        'serial' => 'integer',
        'unit_status' => 'integer',
        'created_by' => 'integer',
        'updated_by' => 'integer',
    ];
}
