<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'name',
        'user_id',
        'school_username',
        'designation_id',
        'country',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'id' => 'integer',
        'user_id' => 'integer',
        'designation_id' => 'integer',
        'created_by' => 'integer',
        'updated_by' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function designation()
    {
        return $this->belongsTo(Designation::class);
    }

    public function school_info()
    {
        return $this->belongsTo(User::class, 'school_username', 'username');
    }
}
