<?php

namespace App\Services\SubmissionService;

use App\Models\Submission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SubmissionArticleUpdate
{
    public function handle(Request $request, $school_username, $id)
    {
        
        // Set by AuthorJwtMiddleware
        $author = $request->attributes->get('author');

        $validator = validator($request->all(), [
            // Must be an active article type of this school
            'articletype_id' => [
                'required',
                'integer',
                Rule::exists('articletypes', 'id')
                    ->where('school_username', $school_username)
                    ->where('status', 1),
            ],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $result = DB::transaction(function () use ($request, $school_username, $author, $id) {
                // Only the author's own submission in this school
                $model = Submission::where('school_username', $school_username)
                    ->where('author_id', $author->id)
                    ->lockForUpdate()
                    ->find($id);

                if (!$model) {
                    return ['code' => 404, 'message' => 'Submission not found'];
                }

                // Once sent for review or decided, the author can no longer change it
                if ($model->submission_status !== 'Draft') {
                    return ['code' => 403, 'message' => 'Only a draft submission can be changed'];
                }

                $model->articletype_id = (int) $request->articletype_id;
                $model->save();

                return [
                    'code' => 200,
                    'message' => 'Submission updated successfully',
                    'data' => [
                        'id' => $model->id,
                        'articletype_id' => $model->articletype_id,
                        'submission_status' => $model->submission_status,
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
                'message' => 'Failed to update submission',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
