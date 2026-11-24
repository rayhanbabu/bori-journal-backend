<?php

namespace App\Services\SubmissionService;

use App\Models\Reviewer;
use App\Models\Submission;
use App\Models\Submissionauthor;
use App\Models\Submissionreviewer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class EditorReviewerAssign
{
    public function handle(Request $request, $school_username)
    {
        $validator = validator($request->all(), [
            // Must be a submission of this school
            'submission_id' => [
                'required',
                'integer',
                Rule::exists('submissions', 'id')->where('school_username', $school_username),
            ],
            // Must be an author account of this school
            'reviewer_author_id' => [
                'required',
                'integer',
                Rule::exists('authors', 'id')->where('school_username', $school_username),
            ],
            'review_step' => 'required|integer|min:1|max:20',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $reviewerAuthorId = (int) $request->reviewer_author_id;

        try {
            $result = DB::transaction(function () use ($request, $school_username, $reviewerAuthorId) {
                // Lock the submission: two assignments at once cannot both pass the checks
                $submission = Submission::where('school_username', $school_username)
                    ->lockForUpdate()
                    ->find($request->submission_id);

                if (!$submission) {
                    return $this->fail(404, 'Submission not found');
                }

                if (!in_array($submission->submission_status, ['Submitted', 'Review'], true)) {
                    return $this->fail(422, 'Reviewers can only be assigned to a submitted submission (current status: ' . $submission->submission_status . ')');
                }

                // Must be a verified reviewer of this school with an active account and reviewer access
                $reviewer = Reviewer::where('school_username', $school_username)
                    ->where('author_id', $reviewerAuthorId)
                    ->where('verify_status', 1)
                    ->whereHas('author', function ($q) {
                        $q->where('status', 1)->where('reviewer_access', 'Yes');
                    })
                    ->first();

                if (!$reviewer) {
                    return $this->fail(422, 'This person is not an active, verified reviewer of this school', 'reviewer_author_id');
                }

                // Blind review: nobody reviews their own paper
                $isOwnPaper = (int) $submission->author_id === $reviewerAuthorId
                    || Submissionauthor::where('submission_id', $submission->id)
                        ->where(function ($q) use ($reviewerAuthorId, $reviewer) {
                            $q->where('author_id', $reviewerAuthorId)
                                ->orWhere('email', mb_strtolower((string) $reviewer->author->email));
                        })
                        ->exists();

                if ($isOwnPaper) {
                    return $this->fail(422, 'An author of this submission cannot review it', 'reviewer_author_id');
                }

                $step = (int) $request->review_step;

                $alreadyAssigned = Submissionreviewer::where('submission_id', $submission->id)
                    ->where('review_step', $step)
                    ->where('reviewer_author_id', $reviewerAuthorId)
                    ->exists();

                if ($alreadyAssigned) {
                    return $this->fail(422, "This reviewer is already assigned to this submission in step {$step}", 'reviewer_author_id');
                }

                $model = new Submissionreviewer();
                $model->school_username = $school_username;
                $model->submission_id = $submission->id;
                $model->reviewer_author_id = $reviewerAuthorId;
                $model->review_step = $step;
                $model->review_status = 'Pending';
                $model->editor_status1 = 'Pending';
                $model->author_status = 'Pending';
                $model->editor_status2 = 'Pending';
                $model->save();

                // First reviewer assigned: the submission is now under review
                if ($submission->submission_status === 'Submitted') {
                    $submission->submission_status = 'Review';
                    $submission->save();
                }

                $model->load('reviewerAuthor:id,title,name,email');

                return [
                    'code' => 200,
                    'message' => 'Reviewer assigned successfully',
                    'data' => [
                        'assignment' => $model,
                        'submission_status' => $submission->submission_status,
                    ],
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
                'message' => 'Failed to assign reviewer',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    private function fail(int $code, string $message, ?string $field = null): array
    {
        $result = ['code' => $code, 'message' => $message];
        if ($field) {
            $result['errors'] = [$field => [$message]];
        }

        return $result;
    }
}
