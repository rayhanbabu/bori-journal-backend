<?php

namespace App\Services\Setting\SettingService;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SettingAdd
{
    public function handle(Request $request, $school_username)
    {
        DB::beginTransaction();
        try {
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

            $exists = Setting::where('school_username', $school_username)->exists();
            if ($exists) {
                return response()->json([
                    'message' => 'Setting already exists for this school',
                ], 400);
            }

            $model = new Setting();
            $model->school_username = $school_username;
            $model->section_merit_label = $request->section_merit_label;
            $model->class_merit_label = $request->class_merit_label;
            $model->designation1 = $request->designation1;
            $model->designation2 = $request->designation2;
            $model->marksheet_signature_show = $request->marksheet_signature_show ?? 'No';
            $model->marksheet_attendance_show = $request->marksheet_attendance_show ?? 'No';
            $model->marksheet_guardian_show = $request->marksheet_guardian_show ?? 'No';
            $model->section_merit_status = $request->section_merit_status ?? 'No';
            $model->class_merit_status = $request->class_merit_status ?? 'No';
            $model->save();

            DB::commit();

            return response()->json([
                'message' => 'Data added successfully',
            ], 200);
        } catch (\Exception $e) {
            DB::rollback();

            return response()->json([
                'message' => 'Failed to Add ',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
