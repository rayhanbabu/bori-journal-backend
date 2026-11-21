<?php

namespace App\Services\ReviewerService;

use App\Models\Reviewer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReviewerUpdate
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

        try {
            $result = DB::transaction(function () use ($request, $school_username, $author) {
                // Lock the row so an admin verifying at the same moment cannot be overwritten
                $model = Reviewer::where('school_username', $school_username)
                    ->where('author_id', $author->id)
                    ->lockForUpdate()
                    ->first();

                if (!$model) {
                    return ['code' => 404, 'message' => 'You have not applied as a reviewer'];
                }

                if ((int) $model->verify_status === 1) {
                    return ['code' => 403, 'message' => 'Your reviewer application is verified and can no longer be edited'];
                }

                foreach (ReviewerRules::FIELDS as $field) {
                    $model->$field = $request->$field;
                }
                $model->save();

                return ['code' => 200, 'message' => 'Data updated successfully'];
            });

            return response()->json([
                'status' => $result['code'] === 200 ? 'success' : 'error',
                'message' => $result['message'],
            ], $result['code']);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update reviewer application',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
