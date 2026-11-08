<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Leaveconfiger extends Model
{
    use HasFactory;

    protected $casts = [
        'id' => 'integer',
        'leavecategory_id' => 'integer',
        'leavepolicy_id' => 'integer',
        'max_leave_day' => 'integer',
        'max_leave_day_per_month' => 'integer',
        'max_consecutive_leave_day' => 'integer',
        'apply_leave_before_day' => 'integer',
        'diffrence_day_after_apply_leave' => 'integer',
        'is_single_approval' => 'integer',
        'is_sequential_approval' => 'integer',
        'created_by' => 'integer',
        'updated_by' => 'integer',
    ];

    public function leavecategory()
    {
        return $this->belongsTo(Leavecategory::class, 'leavecategory_id');
    }

    public function leavepolicy()
    {
        return $this->belongsTo(Leavepolicy::class, 'leavepolicy_id');
    }
}
