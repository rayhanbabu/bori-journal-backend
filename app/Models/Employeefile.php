<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Employeefile extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_username',
        'employee_id',
        'file',
        'file_name',
    ];

    protected $casts = [
        'id' => 'integer',
        'employee_id' => 'integer',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}
