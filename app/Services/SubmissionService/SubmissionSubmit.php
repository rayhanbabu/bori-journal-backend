<?php

namespace App\Services\SubmissionService;

use App\Models\Submission;
use App\Models\Submissionfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SubmissionSubmit
{
    public function handle(Request $request, $school_username, $id)
    {
        // Set by AuthorJwtMiddleware
        $author = $request->attributes->get('author');

        // Authors may only move their own draft to "Submitted"
        $validator = validator($request->all(), [
            'submission_status' => 'required|in:Submitted',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $result = DB::transaction(function () use ($school_username, $author, $id) {
                // Lock: no edit or second submit can run at the same moment
                $model = Submission::where('school_username', $school_username)
                    ->where('author_id', $author->id)
                    ->lockForUpdate()
                    ->find($id);

                if (!$model) {
                    return ['code' => 404, 'message' => 'Submission not found'];
                }

                if ($model->submission_status !== 'Draft') {
                    return ['code' => 403, 'message' => 'This submission has already been submitted'];
                }

                // Everything required before submitting
                $errors = [];

                if (empty($model->articletype_id)) {
                    $errors['articletype_id'][] = 'Please select an article type.';
                }

                if (trim((string) $model->title) === '') {
                    $errors['title'][] = 'Please enter the title.';
                }

                $hasManuscript = Submissionfile::where('submission_id', $model->id)
                    ->where('file_category', 'Manuscript')
                    ->exists();

                if (!$hasManuscript) {
                    $errors['file_category'][] = 'Please upload the Manuscript file.';
                }

                if ($errors) {
                    return [
                        'code' => 422,
                        'message' => 'The submission is not complete',
                        'errors' => $errors,
                    ];
                }

                $model->submission_status = 'Submitted';
                $model->save();

                return [
                    'code' => 200,
                    'message' => 'Submission submitted successfully',
                    'data' => [
                        'id' => $model->id,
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
            if (isset($result['errors'])) {
                $body['errors'] = $result['errors'];
            }

            return response()->json($body, $result['code']);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to submit',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
