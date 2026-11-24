<?php

namespace App\Services\SubmissionService;

use App\Models\Author;
use App\Models\Submission;
use App\Models\Submissionauthor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SubmissionAuthorAdd
{
    public function handle(Request $request, $school_username, $submission_id)
    {
        // Set by AuthorJwtMiddleware
        $author = $request->attributes->get('author');

        $validator = validator($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'institution' => 'required|string|max:255',
            // Must be an active contribution of this school
            'contribution_id' => [
                'required',
                'integer',
                Rule::exists('contributions', 'id')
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

        $email = mb_strtolower(trim($request->email));

        try {
            $result = DB::transaction(function () use ($request, $school_username, $author, $submission_id, $email) {
                // Only the author's own submission in this school; lock it so two
                // requests with the same email cannot both add a row
                $submission = Submission::where('school_username', $school_username)
                    ->where('author_id', $author->id)
                    ->lockForUpdate()
                    ->find($submission_id);

                if (!$submission) {
                    return ['code' => 404, 'message' => 'Submission not found'];
                }

                if ($submission->submission_status !== 'Draft') {
                    return ['code' => 403, 'message' => 'Only a draft submission can be changed'];
                }

                // Link to a registered author of this school with the same email, if any
                $linkedAuthorId = Author::where('school_username', $school_username)
                    ->where('email', $email)
                    ->value('id');

                // Same email again = update that co-author instead of adding a duplicate
                $model = Submissionauthor::where('submission_id', $submission->id)
                    ->where('email', $email)
                    ->first();

                $action = $model ? 'updated' : 'added';

                if (!$model) {
                    $model = new Submissionauthor();
                    $model->school_username = $school_username;
                    $model->submission_id = $submission->id;
                    $model->email = $email;
                }

                $model->name = trim($request->name);
                $model->institution = trim($request->institution);
                $model->contribution_id = (int) $request->contribution_id;
                $model->author_id = $linkedAuthorId;
                $model->save();

                $model->load('contribution:id,contribution_name');

                return [
                    'code' => 200,
                    'message' => $action === 'added' ? 'Author added successfully' : 'Author updated successfully',
                    'data' => [
                        'action' => $action,
                        'author' => $model,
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
                'message' => 'Failed to save author',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
