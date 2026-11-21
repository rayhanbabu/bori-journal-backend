<?php
namespace App\Services\Setting\QuestionService;

use App\Models\Question;
use Illuminate\Support\Facades\DB;

class QuestionUpdate
{
    public function handle($request,$school_username, $id)
    {

        DB::beginTransaction();
        try {

            $user_auth = user();
            $model = Question::where('school_username', $school_username)->findOrFail($id);

            $validator = validator($request->all(), [
                'question_name' => 'required|string',
                'step_number' => 'required|integer',
                'rating' => 'nullable|integer',
                'serial' => 'nullable|integer',
                'status' => 'nullable|boolean',
            ]);

         if ($validator->fails()) {
             return response()->json([
                 'message' => 'Validation failed',
                 'errors' => $validator->errors(),
              ], 422);
          }

          $model->question_name = $request->question_name;
          $model->step_number = $request->step_number;
          $model->rating = $request->rating;
          $model->serial = $request->serial;
          $model->status = $request->status ?? $model->status;
          $model->updated_by = $user_auth->id;
          $model->save();

            DB::commit();

            return response()->json([
                'message' => 'Data updated successfully',
            ], 200);

        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update question',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

}
