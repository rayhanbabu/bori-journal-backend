<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Settlement extends Model
{
    use HasFactory;

    protected static function booted()
    {
        static::creating(function ($model) {
            $model->track_id = self::generateUniqueOrderNumber();
        });
    }

    protected static function generateUniqueOrderNumber($prefix = 'A', $maxAttempts = 10)
    {
        for ($i = 0; $i < $maxAttempts; $i++) {
            $id = $prefix . now()->format('YmdHis') . random_int(100, 999);
            if (!static::where('track_id', $id)->exists()) {
                return $id;
            }
            usleep(50_000);
        }
        throw new \RuntimeException("Failed to generate unique order_number");
    }

    public function school()
    {
        return $this->belongsTo(School::class, 'school_username', 'school_username');
    }

}
