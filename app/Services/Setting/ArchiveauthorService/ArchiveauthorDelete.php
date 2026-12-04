<?php

namespace App\Services\Setting\ArchiveauthorService;

use App\Models\Archiveauthor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ArchiveauthorDelete
{
    public function handle(Request $request, $school_username, $id)
    {
        DB::beginTransaction();
        try {
            $model = Archiveauthor::where('school_username', $school_username)->findOrFail($id);
            $model->delete();

            DB::commit();

            return response()->json([
                'message' => 'Data deleted successfully',
            ], 200);
        } catch (\Exception $e) {
            DB::rollback();

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete archive author',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
