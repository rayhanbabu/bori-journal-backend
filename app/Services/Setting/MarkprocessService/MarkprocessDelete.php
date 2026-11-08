<?php

namespace App\Services\Setting\MarkprocessService;

use App\Models\Markprocess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MarkprocessDelete
{
    public function handle(Request $request, $school_username, $id)
    {
        DB::beginTransaction();

        try {
            $Markprocess = Markprocess::where('school_username', $school_username)->findOrFail($id);
            $Markprocess->delete();

            DB::commit();

            return response()->json([
                'message' => 'Data deleted successfully',
            ], 200);
        } catch (\Exception $e) {
            DB::rollback();

            return response()->json([
                'message' => 'Failed to delete',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
