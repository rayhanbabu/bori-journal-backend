<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Deviceuser extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_username',
        'device_user_id',
        'user_type',
        'user_id',
    ];

    protected $casts = [
        'id' => 'integer',
        'device_user_id' => 'integer',
        'user_id' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
