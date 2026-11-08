<?php

namespace App\Services\Setting\GradeintervalService;

use App\Models\Gradeinterval;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GradeintervalDelete
{
    public function handle(Request $request, $school_username, $id)
    {
        DB::beginTransaction();
        try {
            $Gradeinterval = Gradeinterval::findOrFail($id);
            $Gradeinterval->delete();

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
