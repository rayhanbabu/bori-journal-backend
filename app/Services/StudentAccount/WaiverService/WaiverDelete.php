<?php

namespace App\Services\StudentAccount\WaiverService;

use App\Models\Waiver;
use App\Models\Waiverinvoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WaiverDelete
{
    public function handle(Request $request, $school_username, $id)
    {
        $waiver = Waiver::where('id', $id)
            ->where('school_username', $school_username)
            ->first();

        if (!$waiver) {
            return response()->json([
                'message' => 'Waiver not found',
            ], 404);
        }

        if ($waiver->waiver_status == 1) {
            return response()->json([
                'message' => 'Approved waiver cannot be deleted',
            ], 400);
        }

        DB::beginTransaction();
        try {
            Waiverinvoice::where('waiver_id', $waiver->id)
                ->where('school_username', $school_username)
                ->delete();

            $waiver->delete();

            DB::commit();

            return response()->json([
                'message' => 'Waiver deleted successfully',
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Failed to delete waiver',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
