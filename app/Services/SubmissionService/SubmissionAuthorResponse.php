<?php

namespace App\Services\SubmissionService;

use App\Models\Submissionquestion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Author writes (or edits) the response to one reviewer comment
 * on their own submission.
 *
 * Allowed only after the editor forwarded the review (editor_status1 = ForwardToAuthor)
 * and before the author finished responding (author_status = Pending).
 */
class SubmissionAuthorResponse
{
    public function handle(Request $request, $school_username)
    {
        $validator = validator($request->all(), [
            'submissionquestion_id' => 'required|integer',
            'author_response' => 'required|string|max:10000',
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
                // Only question rows of my own submissions in this school
                $model = Submissionquestion::with([
                        'submissionreviewer' => function ($q) {
                            $q->lockForUpdate();
                        },
                        'question:id,question_name,rating',
                    ])
                    ->where('school_username', $school_username)
                    ->whereHas('submission', function ($q) use ($author) {
                        $q->where('author_id', $author->id);
                    })
                    ->lockForUpdate()
                    ->find($request->submissionquestion_id);

                // Not forwarded yet: the author must not know this review exists
                if (!$model || !$model->submissionreviewer || $model->submissionreviewer->editor_status1 !== 'ForwardToAuthor') {
                    return ['code' => 404, 'message' => 'Review question not found'];
                }

                if ($model->submissionreviewer->author_status !== 'Pending') {
                    return ['code' => 422, 'message' => 'Your response to this review is already submitted and cannot be changed'];
                }

                $model->author_response = $request->author_response;
                $model->save();

                // Blind review: never send reviewer identity to the author
                $model->unsetRelation('submissionreviewer');
                $model->makeHidden('reviewer_author_id');

                return [
                    'code' => 200,
                    'message' => 'Response saved successfully',
                    'data' => $model,
                ];
            });

            $body = ['message' => $result['message']];
            if (isset($result['data'])) {
                $body['data'] = $result['data'];
            } else {
                $body['status'] = 'error';
            }

            return response()->json($body, $result['code']);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to save response',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
