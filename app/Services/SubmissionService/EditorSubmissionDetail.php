<?php

namespace App\Services\SubmissionService;

use App\Models\Submission;
use Illuminate\Http\Request;

/**
 * One submission of this school ({id} = submission id) for the editor:
 * full author info, co-authors, all files, and every reviewer assignment
 * (by review step) with its questions, reviewer comments and author responses.
 */
class EditorSubmissionDetail
{
    public function handle(Request $request, $school_username, $id)
    {
        $submission = Submission::with([
                'author:id,title,name,email,phone,country',
                'articletype:id,article_type_name',
                'volume:id,volume_name',
                'issue:id,issue_name',
                'files' => function ($q) {
                    $q->select('id', 'submission_id', 'file_category', 'file_name', 'file_title', 'created_at')
                        ->orderBy('id');
                },
                'authors' => function ($q) {
                    $q->select('id', 'submission_id', 'author_id', 'name', 'email', 'institution', 'contribution_id')
                        ->with('contribution:id,contribution_name')
                        ->orderBy('id');
                },
                'reviewers' => function ($q) {
                    $q->with([
                            'reviewerAuthor:id,title,name,email',
                            'questions' => function ($q) {
                                $q->select('id', 'submissionreviewer_id', 'question_id', 'review_step', 'reviewer_comment', 'author_response', 'rating', 'updated_at')
                                    ->with('question:id,question_name,rating,serial')
                                    ->orderBy('id');
                            },
                        ])
                        ->orderBy('review_step')
                        ->orderBy('id');
                },
            ])
            ->withCount('files')
            ->where('school_username', $school_username)
            ->find($id);

        if (!$submission) {
            return response()->json([
                'status' => 'error',
                'message' => 'Submission not found',
            ], 404);
        }

        return response()->json([
            'data' => $submission,
        ]);
    }
}
