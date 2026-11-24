<?php

namespace App\Services\SubmissionService;

use App\Models\Submissionquestion;
use App\Models\Submissionreviewer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Reviewer final submit of one assignment ({id} = submissionreviewer id).
 *
 * Every question of this assignment must have a reviewer_comment.
 * Then review_status = Completed and review_at = now. After this the
 * comments cannot be changed.
 */
class ReviewerFinalSubmit
{
    public function handle(Request $request, $school_username, $id)
    {
        $validator = validator($request->all(), [
            'review_status' => 'required|in:Completed',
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
            $result = DB::transaction(function () use ($school_username, $author, $id) {
                // Lock the assignment: no comment change while submitting
                $assignment = Submissionreviewer::where('school_username', $school_username)
                    ->where('reviewer_author_id', $author->id)
                    ->lockForUpdate()
                    ->find($id);

                if (!$assignment) {
                    return ['code' => 404, 'message' => 'Review assignment not found'];
                }

                if ($assignment->review_status === 'Completed') {
                    return ['code' => 422, 'message' => 'This review is already submitted'];
                }

                if ($assignment->review_status !== 'Acknowledge') {
                    return ['code' => 422, 'message' => 'Start the review first'];
                }

                $questions = Submissionquestion::with('question:id,question_name')
                    ->where('submissionreviewer_id', $assignment->id)
                    ->orderBy('id')
                    ->get(['id', 'question_id', 'reviewer_comment']);

                if ($questions->isEmpty()) {
                    return ['code' => 422, 'message' => 'This review has no questions. Start the review first'];
                }

                // Every question needs a comment
                $missing = $questions->filter(function ($row) {
                    return trim((string) $row->reviewer_comment) === '';
                });

                if ($missing->isNotEmpty()) {
                    return [
                        'code' => 422,
                        'message' => "Please write a comment for all questions ({$missing->count()} of {$questions->count()} not answered)",
                        'errors' => [
                            'questions' => $missing->map(function ($row) {
                                return [
                                    'submissionquestion_id' => $row->id,
                                    'question_name' => $row->question?->question_name,
                                ];
                            })->values(),
                        ],
                    ];
                }

                $assignment->review_status = 'Completed';
                $assignment->review_at = now();
                $assignment->save();

                return [
                    'code' => 200,
                    'message' => 'Review submitted successfully',
                    'data' => $assignment,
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
                'message' => 'Failed to submit review',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
