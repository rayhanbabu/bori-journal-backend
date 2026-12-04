<?php

namespace App\Services\SubmissionService;

use App\Models\Submissionreviewer;
use Illuminate\Http\Request;

/**
 * One review assignment of the logged-in reviewer ({id} = submissionreviewer id),
 * with the submission (blind: no author info) and its review questions.
 *
 * Questions are empty until the reviewer calls review_start.
 */
class ReviewerSubmissionDetail
{
    public function handle(Request $request, $school_username, $id)
    {
        // Set by AuthorJwtMiddleware
        $author = $request->attributes->get('author');

        $assignment = Submissionreviewer::with([
                'submission' => function ($q) {
                    $q->select('id', 'articletype_id', 'volume_id', 'issue_id', 'title', 'abstract', 'keywords', 'submission_status', 'created_at')
                        ->with([
                            'articletype:id,article_type_name',
                            'volume:id,volume_name',
                            'issue:id,issue_name',
                            'files' => function ($q) {
                                $q->select('id', 'submission_id', 'file_category', 'file_title', 'created_at')
                                    ->whereIn('file_category', ReviewerSubmissionList::BLIND_FILE_CATEGORIES)
                                    ->orderBy('id');
                            },
                        ]);
                },
                'questions' => function ($q) {
                    $q->select('id', 'submissionreviewer_id', 'question_id', 'review_step', 'reviewer_comment', 'author_response', 'rating', 'updated_at')
                        ->with('question:id,question_name,rating,serial')
                        ->orderBy('id');
                },
            ])
            ->where('school_username', $school_username)
            ->where('reviewer_author_id', $author->id)
            ->find($id);

        if (!$assignment) {
            return response()->json([
                'status' => 'error',
                'message' => 'Review assignment not found',
            ], 404);
        }

        return response()->json([
            'data' => $assignment,
        ]);
    }
}
