<?php

namespace App\Services\SubmissionService;

use App\Models\Submissionfile;
use App\Models\Submissionquestion;
use App\Models\Submissionreviewer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Author final submit of their responses to one forwarded review
 * ({id} = submissionreviewer id, shown as reviews[].id in submission-detail).
 *
 * Every question of all forwarded reviews of the same submission and review_step
 * must have an author_response, and the revised manuscript of this step must be
 * uploaded (AnyManuscript1 for step 1, AnyManuscript2 for step 2).
 * Then author_status = Completed and author_status_at = now. After this the
 * responses cannot be changed.
 */
class SubmissionAuthorFinalSubmit
{
    public function handle(Request $request, $school_username, $id)
    {
        $validator = validator($request->all(), [
            'author_status' => 'required|in:Completed',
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
                // Only reviews of my own submissions; lock so no response changes while submitting
                $assignment = Submissionreviewer::where('school_username', $school_username)
                    ->whereHas('submission', function ($q) use ($author) {
                        $q->where('author_id', $author->id);
                    })
                    ->lockForUpdate()
                    ->find($id);

                // Not forwarded yet: the author must not know this review exists
                if (!$assignment || $assignment->editor_status1 !== 'ForwardToAuthor') {
                    return ['code' => 404, 'message' => 'Review not found'];
                }

                if ($assignment->author_status !== 'Pending') {
                    return ['code' => 422, 'message' => 'Your response to this review is already submitted'];
                }

                // Questions of every review of this step forwarded to the author.
                // Reviews not forwarded yet are left out: the author cannot see or answer them.
                $questions = Submissionquestion::with('question:id,question_name')
                    ->whereHas('submissionreviewer', function ($q) use ($assignment) {
                        $q->where('submission_id', $assignment->submission_id)
                            ->where('review_step', $assignment->review_step)
                            ->where('editor_status1', 'ForwardToAuthor');
                    })
                    ->orderBy('id')
                    ->get(['id', 'submissionreviewer_id', 'question_id', 'author_response']);

                // Every question needs a response
                $missing = $questions->filter(function ($row) {
                    return trim((string) $row->author_response) === '';
                });

                if ($missing->isNotEmpty()) {
                    return [
                        'code' => 422,
                        'message' => "Please write a response for all questions ({$missing->count()} of {$questions->count()} not answered)",
                        'errors' => [
                            'questions' => $missing->map(function ($row) {
                                return [
                                    'review_id' => $row->submissionreviewer_id,
                                    'submissionquestion_id' => $row->id,
                                    'question_name' => $row->question?->question_name,
                                ];
                            })->values(),
                        ],
                    ];
                }

                // The revised manuscript of this step must be uploaded first
                // (step 1 -> Manuscript1 / AnyManuscript1, step 2 -> Manuscript2 / AnyManuscript2)
                $revisionCategory = array_search((int) $assignment->review_step, SubmissionFileAdd::REVISION_STEP, true);

                if ($revisionCategory !== false) {
                    $anonymousCategory = SubmissionFileAdd::ANONYMOUS_FOR[$revisionCategory];

                    $hasRevision = Submissionfile::where('submission_id', $assignment->submission_id)
                        ->where('file_category', $anonymousCategory)
                        ->exists();

                    if (!$hasRevision) {
                        return [
                            'code' => 422,
                            'message' => "Please upload the revised manuscript ({$revisionCategory}) before submitting your response",
                            'errors' => ['file_category' => ["{$anonymousCategory} is missing. Upload {$revisionCategory} first."]],
                        ];
                    }
                }

                $assignment->author_status = 'Completed';
                $assignment->author_status_at = now();
                $assignment->save();

                return [
                    'code' => 200,
                    'message' => 'Response submitted successfully',
                    // Blind review: no reviewer identity or reviewer-side fields
                    'data' => $assignment->only([
                        'id', 'submission_id', 'review_step',
                        'editor_status1', 'editor_status1_at',
                        'author_status', 'author_status_at',
                        'editor_status2', 'editor_status2_at',
                    ]),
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
                'message' => 'Failed to submit response',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
