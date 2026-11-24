<?php

namespace App\Services\SubmissionService;

use App\Models\Submissionreviewer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Editor second decision on one assignment ({id} = submissionreviewer id),
 * after the author submitted the response (author_status = Completed).
 *
 *  - Finish:          only editor_status2 / editor_status2_at are updated.
 *  - ForwardNextStep: same update, plus a new assignment for the same reviewer
 *                     with review_step + 1 (all statuses Pending), so the reviewer
 *                     reviews the revised manuscript.
 */
class EditorFinalSubmit2
{
    // Same limit as reviewer assign
    private const MAX_STEP = 5;

    public function handle(Request $request, $school_username, $id)
    {
        $validator = validator($request->all(), [
            'editor_status2' => 'required|in:ForwardNextStep,Finish',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $decision = $request->editor_status2;

        try {
            $result = DB::transaction(function () use ($school_username, $id, $decision) {
                $assignment = Submissionreviewer::where('school_username', $school_username)
                    ->lockForUpdate()
                    ->find($id);

                if (!$assignment) {
                    return ['code' => 404, 'message' => 'Review assignment not found'];
                }

                if ($assignment->author_status !== 'Completed') {
                    return ['code' => 422, 'message' => 'The author has not submitted the response to this review yet'];
                }

                if ($assignment->editor_status2 !== 'Pending') {
                    return ['code' => 422, 'message' => 'The final decision on this review is already made'];
                }

                $nextAssignment = null;

                if ($decision === 'ForwardNextStep') {
                    $nextStep = (int) $assignment->review_step + 1;

                    if ($nextStep > self::MAX_STEP) {
                        return ['code' => 422, 'message' => 'Maximum review step (' . self::MAX_STEP . ') reached'];
                    }

                    $exists = Submissionreviewer::where('submission_id', $assignment->submission_id)
                        ->where('review_step', $nextStep)
                        ->where('reviewer_author_id', $assignment->reviewer_author_id)
                        ->exists();

                    if ($exists) {
                        return ['code' => 422, 'message' => "This reviewer is already assigned to step {$nextStep}"];
                    }

                    $nextAssignment = new Submissionreviewer();
                    $nextAssignment->school_username = $assignment->school_username;
                    $nextAssignment->submission_id = $assignment->submission_id;
                    $nextAssignment->reviewer_author_id = $assignment->reviewer_author_id;
                    $nextAssignment->review_step = $nextStep;
                    $nextAssignment->review_status = 'Pending';
                    $nextAssignment->editor_status1 = 'Pending';
                    $nextAssignment->author_status = 'Pending';
                    $nextAssignment->editor_status2 = 'Pending';
                    $nextAssignment->save();
                }

                $assignment->editor_status2 = $decision;
                $assignment->editor_status2_at = now();
                $assignment->save();

                return [
                    'code' => 200,
                    'message' => $nextAssignment
                        ? "Review forwarded to step {$nextAssignment->review_step} successfully"
                        : 'Review finished successfully',
                    'data' => [
                        'assignment' => $assignment,
                        'next_assignment' => $nextAssignment,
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
                'message' => 'Failed to save the final decision',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
