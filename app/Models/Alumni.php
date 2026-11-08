<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Alumni extends Model
{
    use HasFactory;

      public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    
    public function user_role()
    {
        return $this->hasOne(User_role::class, 'user_id', 'user_id');
    }

    
      public function school_info()
      {
          return $this->belongsTo(User::class, 'school_username', 'username');
      }

}
