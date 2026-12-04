<?php

namespace App\Services\SubmissionService;

use App\Models\School;
use App\Models\Submission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SubmissionArticleAdd
{
    public function handle(Request $request, $school_username)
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

        // Current volume / issue of the journal (school)
        $school = School::where('school_username', $school_username)
            ->first(['id', 'current_volume_id', 'current_issue_id']);

        DB::beginTransaction();
        try {
            $model = new Submission();
            $model->school_username = $school_username;
            $model->author_id = $author->id;
            $model->articletype_id = (int) $request->articletype_id;
            $model->volume_id = $school?->current_volume_id;
            $model->issue_id = $school?->current_issue_id;
            $model->submission_status = 'Draft';
            $model->save();

            DB::commit();

            return response()->json([
                'message' => 'Submission created successfully',
                'data' => [
                    'id' => $model->id,
                    'articletype_id' => $model->articletype_id,
                    'volume_id' => $model->volume_id,
                    'issue_id' => $model->issue_id,
                    'submission_status' => $model->submission_status,
                ],
            ], 200);

        } catch (\Exception $e) {
            DB::rollback();

            return response()->json([
                'message' => 'Failed to create submission',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
