<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_username',
        'section_merit_label',
        'class_merit_label',
        'designation1',
        'designation2',
        'marksheet_signature_show',
        'marksheet_attendance_show',
        'marksheet_guardian_show',
        'section_merit_status',
        'class_merit_status',
    ];

    public function school()
    {
        return $this->belongsTo(School::class, 'school_username', 'school_username');
    }
}
