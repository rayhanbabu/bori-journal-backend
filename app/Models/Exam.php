<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Exam extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_username',
        'exam_name',
        'exam_full_name',
        'exam_status',
        'serial',
        'instruction',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'id' => 'integer',
        'exam_status' => 'integer',
        'serial' => 'integer',
        'created_by' => 'integer',
        'updated_by' => 'integer',
    ];

    protected function instruction(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value
                ? array_values(array_filter(array_map('trim', explode('-', $value))))
                : [],
            set: fn ($value) => is_array($value)
                ? implode('-', array_map('trim', array_filter($value)))
                : $value,
        );
    }
}
