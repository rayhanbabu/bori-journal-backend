<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Smsbuy extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_username',
        'payment_type',
        'tran_id',
        'remark',
        'payment_method',
        'payment_status',
        'payment_status_message',
        'bank_tran_id',
        'amount',
        'gateway_charge',
        'total_amount',
        'sms_count',
        'unit_cost',
        'payment_time',
        'date',
        'year',
        'month',
        'day',
        'created_by',
        'updated_by',
    ];

    public function school()
    {
        return $this->belongsTo(School::class, 'school_username', 'school_username');
    }

    public function created_by_user()
    {
        return $this->belongsTo(User::class, 'created_by', 'id');
    }
}
