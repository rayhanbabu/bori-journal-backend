<?php

namespace App\Services\SubmissionService;

use App\Models\Submission;
use App\Models\Submissionreviewer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Editor first decision on one assignment ({id} = submissionreviewer id):
 * forward the reviewer's comments to the author.
 *
 * Needs review_status = Completed (reviewer final submitted) for every reviewer
 * of the same submission and review_step (Canceled reviewers are ignored), and editor_status1 = Pending. Sets editor_status1 = ForwardToAuthor and
 * editor_status1_at = now. After this the editor cannot edit the comments.
 */
class EditorFinalSubmit1
{
    public function handle(Request $request, $school_username, $id)
    {
        $validator = validator($request->all(), [
            'editor_status1' => 'required|in:ForwardToAuthor',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $submissionId = Submissionreviewer::where('school_username', $school_username)
                ->whereKey($id)
                ->value('submission_id');

            $result = DB::transaction(function () use ($school_username, $id, $submissionId) {
                // Lock the submission (same as reviewer assign): no new reviewer while forwarding
                Submission::whereKey($submissionId)->lockForUpdate()->first();

                // Lock the assignment: no comment edit while forwarding
                $assignment = Submissionreviewer::where('school_username', $school_username)
                    ->lockForUpdate()
                    ->find($id);

                if (!$assignment) {
                    return ['code' => 404, 'message' => 'Review assignment not found'];
                }

                if ($assignment->review_status !== 'Completed') {
                    return ['code' => 422, 'message' => 'The reviewer has not submitted this review yet'];
                }

                if ($assignment->editor_status1 !== 'Pending') {
                    return ['code' => 422, 'message' => 'This review is already forwarded to the author'];
                }

                $notCompleted = Submissionreviewer::where('submission_id', $assignment->submission_id)
                    ->where('review_step', $assignment->review_step)
                    ->whereNotIn('review_status', ['Completed', 'Canceled'])
                    ->count();

                if ($notCompleted > 0) {
                    return ['code' => 422, 'message' => "All reviewers of this step must complete their review first ({$notCompleted} not completed)"];
                }

                $assignment->editor_status1 = 'ForwardToAuthor';
                $assignment->editor_status1_at = now();
                $assignment->save();

                return [
                    'code' => 200,
                    'message' => 'Review forwarded to the author successfully',
                    'data' => $assignment,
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
                'message' => 'Failed to forward review',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
