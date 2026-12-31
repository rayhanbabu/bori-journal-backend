<?php

namespace App\Services\SubmissionService;

use App\Models\Question;
use App\Models\Submissionquestion;
use App\Models\Submissionreviewer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Reviewer answers one assignment (submissionreviewer) with review_status:
 *
 *  - Canceled:    only review_status is updated, no questions are created.
 *                 A canceled review cannot be started again.
 *  - Acknowledge: starts the review.
 *
 * Acknowledge copies the school's active questions of that assignment's review_step
 * into submissionquestions. Safe to call again: questions already there
 * are kept as they are, and only missing ones are added.
 */
class ReviewerReviewStart
{
    public function handle(Request $request, $school_username)
    {
        $validator = validator($request->all(), [
            'submissionreviewer_id' => 'required|integer',
            'review_status' => 'required|in:Canceled,Acknowledge',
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
                // Lock the assignment: two start calls at once cannot both insert
                $assignment = Submissionreviewer::where('school_username', $school_username)
                    ->where('reviewer_author_id', $author->id)
                    ->lockForUpdate()
                    ->find($request->submissionreviewer_id);

                if (!$assignment) {
                    return ['code' => 404, 'message' => 'Review assignment not found'];
                }

                if ($assignment->review_status === 'Canceled') {
                    return ['code' => 422, 'message' => 'This review is already canceled'];
                }

                // Pending = not started, Acknowledge = started (calling again only adds missing questions)
                if (!in_array($assignment->review_status, ['Pending', 'Acknowledge'], true)) {
                    return ['code' => 422, 'message' => 'This review is already completed'];
                }

                if ($request->review_status === 'Canceled') {
                    $assignment->review_status = 'Canceled';
                    $assignment->save();

                    return [
                        'code' => 200,
                        'message' => 'Review canceled successfully',
                        'data' => [
                            'submissionreviewer_id' => $assignment->id,
                            'submission_id' => $assignment->submission_id,
                            'review_step' => $assignment->review_step,
                            'review_status' => $assignment->review_status,
                        ],
                    ];
                }

                $questions = Question::where('school_username', $school_username)
                    ->where('step_number', $assignment->review_step)
                    ->where('status', 1)
                    ->orderByRaw('serial IS NULL, serial')
                    ->orderBy('id')
                    ->get(['id']);

                if ($questions->isEmpty()) {
                    return ['code' => 422, 'message' => "No active questions are set for review step {$assignment->review_step}"];
                }

                $existingIds = Submissionquestion::where('submissionreviewer_id', $assignment->id)
                    ->pluck('question_id')
                    ->all();

                $now = now();
                $rows = [];
                foreach ($questions as $question) {
                    if (in_array($question->id, $existingIds, true)) {
                        continue;
                    }
                    $rows[] = [
                        'school_username' => $school_username,
                        'submission_id' => $assignment->submission_id,
                        'submissionreviewer_id' => $assignment->id,
                        'reviewer_author_id' => $assignment->reviewer_author_id,
                        'review_step' => $assignment->review_step,
                        'question_id' => $question->id,
                        'reviewer_comment' => null,
                        'author_response' => null,
                        'rating' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                if ($rows) {
                    Submissionquestion::insert($rows);
                }

                // Questions are created: the reviewer has acknowledged the review
                if ($assignment->review_status === 'Pending') {
                    $assignment->review_status = 'Acknowledge';
                    $assignment->save();
                }

                $data = Submissionquestion::with('question:id,question_name,rating,serial')
                    ->where('submissionreviewer_id', $assignment->id)
                    ->orderBy('id')
                    ->get();

                return [
                    'code' => 200,
                    'message' => $rows ? 'Review started successfully' : 'Review already started',
                    'data' => [
                        'submissionreviewer_id' => $assignment->id,
                        'submission_id' => $assignment->submission_id,
                        'review_step' => $assignment->review_step,
                        'review_status' => $assignment->review_status,
                        'added' => count($rows),
                        'questions' => $data,
                    ],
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
                'message' => 'Failed to start review',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
