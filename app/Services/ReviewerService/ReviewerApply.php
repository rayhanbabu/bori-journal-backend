<?php

namespace App\Services\ReviewerService;

use App\Models\Reviewer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReviewerApply
{
    public function handle(Request $request, $school_username)
    {
        // Set by AuthorJwtMiddleware
        $author = $request->attributes->get('author');

        $validator = validator($request->all(), ReviewerRules::rules($school_username));

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        if (Reviewer::where('author_id', $author->id)->exists()) {
            return response()->json([
                'status' => 'error',
                'message' => 'You have already applied as a reviewer',
            ], 422);
        }

        DB::beginTransaction();
        try {
            $model = new Reviewer();
            $model->school_username = $school_username;
            $model->author_id = $author->id;
            foreach (ReviewerRules::FIELDS as $field) {
                $model->$field = $request->$field;
            }
            $model->verify_status = 0;
            $model->save();

            DB::commit();

            return response()->json([
                'message' => 'Reviewer application submitted successfully',
            ], 200);

        } catch (\Exception $e) {
            DB::rollback();

            return response()->json([
                'message' => 'Failed to submit reviewer application',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
