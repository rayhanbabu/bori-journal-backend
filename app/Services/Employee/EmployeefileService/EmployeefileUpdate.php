<?php

namespace App\Services\Employee\EmployeefileService;

use App\Models\Employeefile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class EmployeefileUpdate
{
    public function handle($request, $school_username, $id)
    {
        DB::beginTransaction();
        try {
            $model = Employeefile::where('id', $id)
                ->where('school_username', $school_username)
                ->first();

            if (!$model) {
                return response()->json([
                    'message' => 'Employee file not found',
                ], 404);
            }

            $validator = validator($request->all(), [
                'employee_id' => [
                    'required',
                    'integer',
                    Rule::exists('employees', 'id')->where(function ($query) use ($school_username) {
                        return $query->where('school_username', $school_username);
                    }),
                ],
                'file_name' => 'required|string',
                'file' => 'nullable|file|mimes:jpeg,jpg,png,gif,webp,pdf|max:4096',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $model->employee_id = $request->employee_id;
            $model->file_name = $request->file_name;

            if ($request->hasFile('file')) {
                $previousFile = $model->file;
                $model->file = $this->uploadFile($request->file('file'));
                $this->deleteStoredFile($previousFile);
            }

            $model->save();

            DB::commit();

            return response()->json([
                'message' => 'Data updated successfully',
            ], 200);
        } catch (\Exception $e) {
            DB::rollback();

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update employee file',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    private function uploadFile($file)
    {
        $directory = public_path('uploads/admin');
        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $fileName = 'employeefile' . rand() . '.' . $file->getClientOriginalExtension();
        $file->move($directory, $fileName);

        return $fileName;
    }

    private function deleteStoredFile($fileName)
    {
        $fileName = $this->storedFileName($fileName);
        if ($fileName === '') {
            return;
        }

        $path = public_path('uploads/admin') . DIRECTORY_SEPARATOR . $fileName;
        clearstatcache(true, $path);

        if (!is_file($path)) {
            return;
        }

        if (!@unlink($path)) {
            throw new \RuntimeException('Previous file could not be removed from uploads/admin. Check that the web server user can delete '.$fileName.'.');
        }
    }

    private function storedFileName($fileName)
    {
        $fileName = trim((string) $fileName);
        if ($fileName === '') {
            return '';
        }

        $path = parse_url($fileName, PHP_URL_PATH);

        return basename($path ?: $fileName);
    }
}
