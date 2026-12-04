<?php

namespace App\Services\SubmissionService;

use App\Models\Submission;
use Illuminate\Http\Request;

/**
 * One of the logged-in author's own submissions ({id} = submission id),
 * with files, co-authors and the reviews the editor has forwarded.
 *
 * Blind review: only reviews with editor_status1 = ForwardToAuthor are shown,
 * and never who the reviewer is (no reviewer_author_id, no reviewer info).
 */
class SubmissionDetail
{
    public function handle(Request $request, $school_username, $id)
    {
        // Set by AuthorJwtMiddleware
        $author = $request->attributes->get('author');

        $submission = Submission::with([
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
                // Forwarded reviews only, without reviewer identity
                'reviewers' => function ($q) {
                    $q->select('id', 'submission_id', 'review_step', 'editor_status1', 'editor_status1_at', 'author_status', 'author_status_at', 'editor_status2', 'editor_status2_at')
                        ->where('editor_status1', 'ForwardToAuthor')
                        ->with([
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
            ->where('author_id', $author->id)
            ->find($id);

        if (!$submission) {
            return response()->json([
                'status' => 'error',
                'message' => 'Submission not found',
            ], 404);
        }

        // Clearer name for the author: these are reviews, not reviewers
        $data = $submission->toArray();
        $data['reviews'] = $data['reviewers'];
        unset($data['reviewers']);

        return response()->json([
            'data' => $data,
        ]);
    }
}
