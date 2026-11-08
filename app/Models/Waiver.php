<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Waiver extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_username',
        'enroll_id',
        'waiver_amount',
        'waiver_status',
        'waiver_desc',
        'waiver_request_by',
        'waiver_approved_by',
        'waiver_approved_at',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'id' => 'integer',
        'enroll_id' => 'integer',
        'waiver_amount' => 'integer',
        'waiver_status' => 'integer',
        'waiver_request_by' => 'integer',
        'waiver_approved_by' => 'integer',
        'waiver_approved_at' => 'datetime',
        'created_by' => 'integer',
        'updated_by' => 'integer',
    ];

    public function enroll()
    {
        return $this->belongsTo(Enroll::class);
    }

    public function student()
    {
        return $this->hasOneThrough(Student::class, Enroll::class, 'id', 'id', 'enroll_id', 'student_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function requestBy()
    {
        return $this->belongsTo(User::class, 'waiver_request_by');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'waiver_approved_by');
    }

    public function invoices()
    {
        return $this->belongsToMany(Invoice::class, 'waiverinvoices', 'waiver_id', 'invoice_id')
            ->withPivot('waiver_amount', 'school_username')
            ->withTimestamps();
    }

    public function waiverinvoices()
    {
        return $this->hasMany(Waiverinvoice::class, 'waiver_id');
    }
}
