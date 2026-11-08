<?php
namespace App\Services\Setting\SubjectService;

use App\Models\Subject;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exception;

class SubjectUpdate
{
    public function handle($request,$school_username, $id)
    {

        DB::beginTransaction();
        try {

            $user_auth =user();
            $model = Subject::findOrFail($id);

            $combinedPassFields = [
                'combined_pass_number1' => ['level2_mark', 'level3_mark', 'level4_mark', 'level5_mark'],
                'combined_pass_number2' => ['level1_mark', 'level3_mark', 'level4_mark', 'level5_mark'],
                'combined_pass_number3' => ['level1_mark', 'level2_mark', 'level4_mark', 'level5_mark'],
                'combined_pass_number4' => ['level1_mark', 'level2_mark', 'level3_mark', 'level5_mark'],
                'combined_pass_number5' => ['level1_mark', 'level2_mark', 'level3_mark', 'level4_mark'],
            ];
            $payload = $request->all();

            foreach ($combinedPassFields as $field => $allowedLevels) {
                $payload[$field] = $this->normalizeCombinedPassNumber($payload[$field] ?? [], $allowedLevels);
            }

            $rules = [
                'subject_name' => 'required',
                'sessionyear_id' => 'required|integer|exists:sessionyears,id',
                'programyear_id' => 'required|integer|exists:programyears,id',
                'level_id' => 'required|integer|exists:levels,id',
                'faculty_id' => 'required|integer|exists:faculties,id',
                'department_id' => 'required|integer|exists:departments,id',
                'section_id' => 'required|integer|exists:sections,id',  
                'religion_id' => 'nullable|exists:religions,id',
                'combined_subject_id' => 'nullable|exists:subjects,id',
                'subject_category' => 'required',
                'subject_type' => 'required',
            ];

            foreach ($combinedPassFields as $field => $allowedLevels) {
                $rules[$field] = 'nullable|array';
                $rules[$field.'.*'] = 'in:'.implode(',', $allowedLevels);
            }

            $validator = validator($payload, $rules);
            

         if ($validator->fails()) {
             return response()->json([
                 'message' => 'Validation failed',
                 'errors' => $validator->errors(),
              ], 422);
          }

          $model->school_username = $school_username;
          $model->subject_name = $request->subject_name;
          $model->sessionyear_id = $request->sessionyear_id;
          $model->programyear_id = $request->programyear_id;
          $model->level_id = $request->level_id;
          $model->faculty_id = $request->faculty_id;
          $model->department_id = $request->department_id;
          $model->section_id = $request->section_id;
          $model->religion_id = $request->religion_id;
          $model->subject_category = $request->subject_category;
          $model->subject_type = $request->subject_type;
          $model->updated_by = $user_auth->id;
          $model->subject_code = $request->subject_code;
          $model->input_lavel1 = $request->input_lavel1;
          $model->input_lavel2 = $request->input_lavel2;
          $model->input_lavel3 = $request->input_lavel3;
          $model->input_lavel4 = $request->input_lavel4;
          $model->input_lavel5 = $request->input_lavel5;
          $model->input_number1 = $request->input_number1;
          $model->input_number2 = $request->input_number2;
          $model->input_number3 = $request->input_number3;
          $model->input_number4 = $request->input_number4;
          $model->input_number5 = $request->input_number5;
          $model->total_number = $request->input_number1+$request->input_number2+$request->input_number3+$request->input_number4+$request->input_number5;
          $model->convert_number1 = $request->convert_number1;
          $model->convert_number2 = $request->convert_number2;
          $model->convert_number3 = $request->convert_number3;
          $model->convert_number4 = $request->convert_number4;
          $model->convert_number5 = $request->convert_number5;
          $model->pass_number1 = $request->pass_number1;
          $model->pass_number2 = $request->pass_number2;
          $model->pass_number3 = $request->pass_number3;
          $model->pass_number4 = $request->pass_number4;
          $model->pass_number5 = $request->pass_number5;
          $model->combined_subject_id  = $request->combined_subject_id;
          foreach ($combinedPassFields as $field => $allowedLevels) {
              $model->{$field} = collect($payload[$field] ?? [])
                  ->filter(function ($level) use ($allowedLevels) {
                      return in_array($level, $allowedLevels, true);
                  })
                  ->unique()
                  ->values()
                  ->all();
          }
          $model->serial = $request->serial;
          $model->gpa_calculation = $request->gpa_calculation;

           $subject_group = $request->sessionyear_id."-".$request->programyear_id."-".$request->level_id
                 ."-".$request->faculty_id."-".$request->department_id."-".$request->section_id;

          $model->subject_group = $subject_group;        
          $model->save();

            DB::commit();

            return response()->json([
                'message' => 'Data updated successfully',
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

    private function normalizeCombinedPassNumber($value, array $allowedLevels): array
    {
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            if (is_array($decoded)) {
                $value = $decoded;
            } else {
                $value = array_values(array_filter(array_map('trim', explode(',', $value))));
            }
        }

        if (!is_array($value)) {
            return [];
        }

        if (!array_is_list($value)) {
            $value = array_values(array_intersect($allowedLevels, array_keys($value)));
        }

        return $value;
    }

}
