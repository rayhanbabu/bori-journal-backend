<?php

namespace App\Services\SubmissionService;

use App\Models\Submissionquestion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Reviewer writes (or edits) the comment on one review question,
 * optionally with a rating.
 *
 * Allowed only while the assignment is Acknowledge (review started, not completed).
 */
class ReviewerCommentUpdate
{
    public function handle(Request $request, $school_username)
    {
        $validator = validator($request->all(), [
            'submissionquestion_id' => 'required|integer',
            'reviewer_comment' => 'required|string|max:10000',
            'rating' => 'nullable|integer|min:0|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        // Set by AuthorJwtMiddleware
        $author = $request->attributes->get('author');

        try {
            $result = DB::transaction(function () use ($request, $school_username, $author) {
                // Only my own question rows of this school
                $model = Submissionquestion::with([
                        'submissionreviewer' => function ($q) {
                            $q->lockForUpdate();
                        },
                        'question:id,question_name,rating',
                    ])
                    ->where('school_username', $school_username)
                    ->where('reviewer_author_id', $author->id)
                    ->lockForUpdate()
                    ->find($request->submissionquestion_id);

                if (!$model || !$model->submissionreviewer) {
                    return ['code' => 404, 'message' => 'Review question not found'];
                }

                $status = $model->submissionreviewer->review_status;
                if ($status !== 'Acknowledge') {
                    $message = $status === 'Completed'
                        ? 'This review is already completed, comments cannot be changed'
                        : 'Start the review first';

                    return ['code' => 422, 'message' => $message];
                }

                // The question's rating is the highest rating allowed
                if ($request->filled('rating')) {
                    $maxRating = $model->question?->rating;
                    if ($maxRating !== null && (int) $request->rating > $maxRating) {
                        return [
                            'code' => 422,
                            'message' => "Rating must be between 0 and {$maxRating}",
                            'errors' => ['rating' => ["Rating must be between 0 and {$maxRating}"]],
                        ];
                    }
                    $model->rating = (int) $request->rating;
                }

                $model->reviewer_comment = $request->reviewer_comment;
                $model->save();

                $model->unsetRelation('submissionreviewer');

                return [
                    'code' => 200,
                    'message' => 'Comment saved successfully',
                    'data' => $model,
                ];
            });

            $body = ['message' => $result['message']];
            if (isset($result['data'])) {
                $body['data'] = $result['data'];
            } else {
                $body['status'] = 'error';
            }
            if (isset($result['errors'])) {
                $body['errors'] = $result['errors'];
            }

            return response()->json($body, $result['code']);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to save comment',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
