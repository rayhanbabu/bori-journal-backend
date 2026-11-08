<?php

namespace App\Services\SmsBuyService;

use App\Models\Smsbuy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SmsBuyUpdate
{
    public function handle(Request $request, $id)
    {
        DB::beginTransaction();

        try {
            $user = user();

            $validator = validator($request->all(), [
                    'school_username' => 'required|string|exists:schools,school_username',
                    'amount' => 'required|integer|min:50|max:10000',
                ]);

            if($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $school_username = $request->school_username;

            $smsbuy = Smsbuy::findOrFail($id);

            if (!$smsbuy) {
                return response()->json([
                    'message' => 'SMS buy record not found',
                ], 404);
            }

            if ($smsbuy->payment_status == 1) {
                return response()->json([
                    'message' => 'Paid SMS buy record cannot be updated',
                ], 400);
            }

           
            $unitCost = config('sms.unit_cost');
            $gatewayCharge = config('sms.gateway_charge', 0);

            $amount = (int) $request->amount;
            $smsCount = ceil($amount / $unitCost);
            $totalAmount = round($amount + $gatewayCharge, 2);

            $smsbuy->update([
                'school_username' => $school_username,
                'amount' => $amount,
                'unit_cost' => $unitCost,
                'total_amount' => $totalAmount,
                'sms_count' => $smsCount,
                'updated_by' => $user->id,
            ]);

            DB::commit();

            return response()->json([
                'message' => 'SMS buy record updated successfully',
                'data' => $smsbuy->fresh(),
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
