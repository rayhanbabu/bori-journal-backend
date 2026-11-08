<?php

namespace App\Services\Employee\EmployeefileService;

use App\Models\Employeefile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class EmployeefileAdd
{
    public function handle(Request $request, $school_username)
    {
        DB::beginTransaction();
        try {
            $validator = validator($request->all(), [
                'employee_id' => [
                    'required',
                    'integer',
                    Rule::exists('employees', 'id')->where(function ($query) use ($school_username) {
                        return $query->where('school_username', $school_username);
                    }),
                ],
                'file_name' => 'required|string',
                'file' => 'required|file|mimes:jpeg,jpg,png,gif,webp,pdf|max:4096',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $model = new Employeefile();
            $model->school_username = $school_username;
            $model->employee_id = $request->employee_id;
            $model->file_name = $request->file_name;
            $model->file = $this->uploadFile($request->file('file'));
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

    private function uploadFile($file)
    {
        $fileName = 'employeefile' . rand() . '.' . $file->getClientOriginalExtension();
        $file->move(public_path('uploads/admin'), $fileName);

        return $fileName;
    }
}
