<?php
namespace App\Services\Setting\VolumeService;

use App\Models\Volume;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VolumeDelete
{
    public function handle(Request $request,$school_username, $id)
    {
        DB::beginTransaction();
        try {
            $model = Volume::where('school_username', $school_username)->findOrFail($id);
            $model->delete();

            DB::commit();
            return response()->json([
                'message' => 'Data deleted successfully',
            ], 200);
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to delete volume',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

}
