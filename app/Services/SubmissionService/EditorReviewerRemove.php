<?php

namespace App\Services\SubmissionService;

use App\Models\Submissionreviewer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Editor removes a reviewer from one review step of a submission.
 *
 * Allowed only while review_status is Pending or Canceled. The assignment row is
 * deleted (with its questions, if the reviewer canceled after starting), so the
 * same reviewer can be assigned again.
 */
class EditorReviewerRemove
{
    private const REMOVABLE = ['Pending', 'Canceled'];

    public function handle(Request $request, $school_username)
    {
        $validator = validator($request->all(), [
            'submission_id' => 'required|integer',
            'reviewer_author_id' => 'required|integer',
            'review_step' => 'required|integer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $result = DB::transaction(function () use ($request, $school_username) {
                // Lock the assignment: the reviewer cannot start the review while it is removed
                $assignment = Submissionreviewer::where('school_username', $school_username)
                    ->where('submission_id', $request->submission_id)
                    ->where('reviewer_author_id', $request->reviewer_author_id)
                    ->where('review_step', $request->review_step)
                    ->lockForUpdate()
                    ->first();

                if (!$assignment) {
                    return ['code' => 404, 'message' => 'Review assignment not found'];
                }

                if (!in_array($assignment->review_status, self::REMOVABLE, true)) {
                    return ['code' => 422, 'message' => "Only a Pending or Canceled reviewer can be removed (current status: {$assignment->review_status})"];
                }

                // submissionquestions rows are deleted by the foreign key (cascade)
                $assignment->delete();

                return ['code' => 200, 'message' => 'Reviewer removed successfully'];
            });

            $body = ['message' => $result['message']];
            if ($result['code'] !== 200) {
                $body['status'] = 'error';
            }

            return response()->json($body, $result['code']);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to remove reviewer',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
