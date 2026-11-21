<?php
namespace App\Services\Setting\ArticletypeService;

use App\Models\Articletype;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ArticletypeDelete
{
    public function handle(Request $request,$school_username, $id)
    {
        DB::beginTransaction();
        try {
            $model = Articletype::where('school_username', $school_username)->findOrFail($id);
            $model->delete();

            DB::commit();
            return response()->json([
                'message' => 'Data deleted successfully',
            ], 200);
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete article type',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

}
