<?php

namespace App\Services\Attendance\LeavecategoryService;

use App\Models\Leavecategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LeavecategoryDelete
{
    public function handle(Request $request, $school_username, $id)
    {
        DB::beginTransaction();
        try {
            $model = Leavecategory::where('school_username', $school_username)->findOrFail($id);
            $model->delete();

            DB::commit();

            return response()->json([
                'message' => 'Data deleted successfully',
            ], 200);
        } catch (\Exception $e) {
            DB::rollback();

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete agent',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
