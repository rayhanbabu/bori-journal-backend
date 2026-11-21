<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Submissionfile extends Model
{
    use HasFactory;

    protected $casts = [
        'id' => 'integer',
        'submission_id' => 'integer',
        'created_by' => 'integer',
        'updated_by' => 'integer',
    ];

    public function submission()
    {
        return $this->belongsTo(Submission::class);
    }
}
