<?php

namespace App\Services\Setting\ArchiveService;

use App\Models\Archive;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class ArchiveDelete
{
    public function handle(Request $request, $school_username, $id)
    {
        DB::beginTransaction();
        try {
            $model = Archive::where('school_username', $school_username)->findOrFail($id);
            $filePath = $model->submission_file
                ? public_path(Archive::FILE_DIR . '/' . $school_username . '/' . $model->submission_file)
                : null;

            $model->delete();

            DB::commit();

            // Remove the file only after the row is gone
            if ($filePath && File::exists($filePath)) {
                File::delete($filePath);
            }

            return response()->json([
                'message' => 'Data deleted successfully',
            ], 200);
        } catch (\Exception $e) {
            DB::rollback();

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete archive',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
