<?php

namespace App\Services\Attendance\StudentshiftService;

use App\Models\Studentshift;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentshiftDelete
{
    public function handle(Request $request, $school_username, $id)
    {
        DB::beginTransaction();

        try {
            $Studentshift = Studentshift::where('school_username', $school_username)->findOrFail($id);
            $Studentshift->delete();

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
