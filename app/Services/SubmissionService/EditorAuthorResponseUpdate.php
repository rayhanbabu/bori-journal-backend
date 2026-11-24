<?php

namespace App\Services\SubmissionService;

use App\Models\Submissionquestion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Editor edits the author's response on one review question of this school.
 *
 * Allowed after the review was forwarded to the author (editor_status1 = ForwardToAuthor)
 * and before the editor's second decision (editor_status2 = Pending).
 */
class EditorAuthorResponseUpdate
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

                $assignment = $model->submissionreviewer;

                if ($assignment->editor_status1 !== 'ForwardToAuthor') {
                    return ['code' => 422, 'message' => 'This review is not forwarded to the author yet'];
                }

                if ($assignment->editor_status2 !== 'Pending') {
                    return ['code' => 422, 'message' => 'The final decision on this review is already made, the response cannot be changed'];
                }

                $model->author_response = $request->author_response;
                $model->save();

                $model->unsetRelation('submissionreviewer');

                return [
                    'code' => 200,
                    'message' => 'Author response updated successfully',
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
                'message' => 'Failed to update author response',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
