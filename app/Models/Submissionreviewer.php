<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Submissionreviewer extends Model
{
    use HasFactory;

    protected $casts = [
        'id' => 'integer',
        'submission_id' => 'integer',
        'reviewer_author_id' => 'integer',
        'review_step' => 'integer',
        'review_at' => 'datetime',
        'editor_status1_at' => 'datetime',
        'author_status_at' => 'datetime',
        'editor_status2_at' => 'datetime',
    ];

    public function submission()
    {
        return $this->belongsTo(Submission::class);
    }

    public function reviewerAuthor()
    {
        return $this->belongsTo(Author::class, 'reviewer_author_id');
    }

    // Review questions created by review_start
    public function questions()
    {
        return $this->hasMany(Submissionquestion::class);
    }
}
