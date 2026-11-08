<?php
namespace App\Services\Setting\ExamService;

use App\Models\Exam;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exception;

class ExamUpdate
{
    public function handle($request,$school_username, $id)
    {

        DB::beginTransaction();
        try {

            $user_auth =user();
            $model = Exam::findOrFail($id);

            $validator = validator($request->all(), [
                'exam_name' => 'required|unique:exams,exam_name,' . $id . 'NULL,id,school_username,' . $school_username,
                'serial' => 'nullable|integer',
            ]);
            

         if ($validator->fails()) {
             return response()->json([
                 'message' => 'Validation failed',
                 'errors' => $validator->errors(),
              ], 422);
          }

          $instruction = $request->instruction;

          $model->exam_name = $request->exam_name;
          $model->exam_full_name = $request->exam_full_name;
          $model->exam_status = $request->status;
          $model->serial = $request->serial;
          $model->instruction = $instruction;
          $model->updated_by = $user_auth->id; 
          
            $model->save();

            DB::commit();

            return response()->json([
                'message' => 'Data updated successfully',
                'data' => [
                    'id' => $model->id,
                    'exam_name' => $model->exam_name,
                    'exam_full_name' => $model->exam_full_name,
                    'exam_status' => $model->exam_status,
                    'serial' => $model->serial,
                    'instruction' => $model->instruction,
                ],
            ], 200);

        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update school',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

   

}
