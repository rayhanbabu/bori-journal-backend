<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Leaveapply extends Model
{
    use HasFactory;

    protected $casts = [
        'leave_year' => 'integer',
        'id' => 'integer',
        'user_id' => 'integer',
        'employee_id' => 'integer',
        'leavecategory_id' => 'integer',
        'leavepolicy_id' => 'integer',
        'day' => 'double',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function leavecategory()
    {
        return $this->belongsTo(Leavecategory::class, 'leavecategory_id');
    }

    public function leavepolicy()
    {
        return $this->belongsTo(Leavepolicy::class, 'leavepolicy_id');
    }
}
