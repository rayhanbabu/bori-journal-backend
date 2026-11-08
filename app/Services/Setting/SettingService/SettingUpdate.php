<?php

namespace App\Services\Setting\SettingService;

use App\Models\Setting;
use Illuminate\Support\Facades\DB;

class SettingUpdate
{
    public function handle($request, $school_username, $id)
    {
        DB::beginTransaction();
        try {
            $model = Setting::where('id', $id)
                ->where('school_username', $school_username)
                ->first();

            if (!$model) {
                return response()->json([
                    'message' => 'Setting not found',
                ], 404);
            }

            $validator = validator($request->all(), [
                'section_merit_label' => 'nullable|string',
                'class_merit_label' => 'nullable|string',
                'designation1' => 'nullable|string',
                'designation2' => 'nullable|string',
                'marksheet_signature_show' => 'nullable|in:Yes,No',
                'marksheet_attendance_show' => 'nullable|in:Yes,No',
                'marksheet_guardian_show' => 'nullable|in:Yes,No',
                'section_merit_status' => 'nullable|in:Yes,No',
                'class_merit_status' => 'nullable|in:Yes,No',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $model->section_merit_label = $request->section_merit_label;
            $model->class_merit_label = $request->class_merit_label;
            $model->designation1 = $request->designation1;
            $model->designation2 = $request->designation2;
            $model->marksheet_signature_show = $request->marksheet_signature_show ?? $model->marksheet_signature_show;
            $model->marksheet_attendance_show = $request->marksheet_attendance_show ?? $model->marksheet_attendance_show;
            $model->marksheet_guardian_show = $request->marksheet_guardian_show ?? $model->marksheet_guardian_show;
            $model->section_merit_status = $request->section_merit_status ?? $model->section_merit_status;
            $model->class_merit_status = $request->class_merit_status ?? $model->class_merit_status;
            $model->save();

            DB::commit();

            return response()->json([
                'message' => 'Data updated successfully',
            ], 200);
        } catch (\Exception $e) {
            DB::rollback();

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update setting',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
