<?php

namespace App\Services\SmsBuyService;

use App\Models\Smsbuy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SmsBuyDelete
{
    public function handle(Request $request, $id)
    {
        DB::beginTransaction();

        try {
         

            $smsbuy = Smsbuy::query()
                ->findOrFail($id);

            if (!$smsbuy) {
                return response()->json([
                    'message' => 'SMS buy record not found',
                ], 404);
            }

            if ($smsbuy->payment_status == 1) {
                return response()->json([
                    'message' => 'Paid SMS buy record cannot be deleted',
                ], 400);
            }

            $smsbuy->delete();

            DB::commit();

            return response()->json([
                'message' => 'SMS buy record deleted successfully',
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
