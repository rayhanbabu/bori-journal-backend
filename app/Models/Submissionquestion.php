<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Submissionquestion extends Model
{
    use HasFactory;

    protected $casts = [
        'id' => 'integer',
        'submission_id' => 'integer',
        'submissionreviewer_id' => 'integer',
        'reviewer_author_id' => 'integer',
        'review_step' => 'integer',
        'question_id' => 'integer',
        'rating' => 'integer',
    ];

    public function question()
    {
        return $this->belongsTo(Question::class);
    }

    public function submission()
    {
        return $this->belongsTo(Submission::class);
    }

    public function submissionreviewer()
    {
        return $this->belongsTo(Submissionreviewer::class);
    }
}
