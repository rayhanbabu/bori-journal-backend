<?php
namespace App\Services\Setting\SupplementaryfileService;

use App\Models\Supplementaryfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SupplementaryfileDelete
{
    public function handle(Request $request,$school_username, $id)
    {
        DB::beginTransaction();
        try {
            $model = Supplementaryfile::where('school_username', $school_username)->findOrFail($id);
            $model->delete();

            DB::commit();
            return response()->json([
                'message' => 'Data deleted successfully',
            ], 200);
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete supplementary file',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

}
