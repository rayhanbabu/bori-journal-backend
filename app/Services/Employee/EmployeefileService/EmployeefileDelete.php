<?php

namespace App\Services\Employee\EmployeefileService;

use App\Models\Employeefile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EmployeefileDelete
{
    public function handle(Request $request, $school_username, $id)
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

            $this->deleteStoredFile($model->file);
            $model->delete();

            DB::commit();

            return response()->json([
                'message' => 'Data deleted successfully',
            ], 200);
        } catch (\Exception $e) {
            DB::rollback();

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete employee file',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    private function deleteStoredFile($fileName)
    {
        if (!$fileName) {
            return;
        }

        $pathFromUrl = parse_url(trim((string) $fileName), PHP_URL_PATH);
        $fileName = basename($pathFromUrl ?: $fileName);
        if ($fileName === '' || $fileName === '.' || $fileName === '..') {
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
}
