<?php

namespace App\Services\SubmissionService;

use App\Models\Submissionquestion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Editor edits a reviewer's comment (and optional rating) on one review question
 * of this school.
 *
 * Allowed only before the comments are forwarded to the author
 * (editor_status1 = Pending). After that the author has already seen them.
 */
class EditorCommentUpdate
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

        try {
            $result = DB::transaction(function () use ($request, $school_username) {
                $model = Submissionquestion::with([
                        'submissionreviewer' => function ($q) {
                            $q->lockForUpdate();
                        },
                        'question:id,question_name,rating',
                    ])
                    ->where('school_username', $school_username)
                    ->lockForUpdate()
                    ->find($request->submissionquestion_id);

                if (!$model || !$model->submissionreviewer) {
                    return ['code' => 404, 'message' => 'Review question not found'];
                }

                if ($model->submissionreviewer->editor_status1 !== 'Pending') {
                    return ['code' => 422, 'message' => 'Comments are already forwarded to the author and cannot be changed'];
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
                    'message' => 'Comment updated successfully',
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
                'message' => 'Failed to update comment',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
