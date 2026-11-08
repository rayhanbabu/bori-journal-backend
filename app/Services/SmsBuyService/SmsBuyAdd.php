<?php

namespace App\Services\SmsBuyService;

use App\Models\School;
use App\Models\Smsbuy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SmsBuyAdd
{
    public function handle(Request $request)
    {
        DB::beginTransaction();

        try {
            $user = user();

            $validator = validator($request->all(), [
                'school_username' => 'required|string|exists:schools,school_username',
                'amount' => 'required|integer|min:20|max:10000',
            ]);

            if($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $school_username = $request->school_username;

            $unitCost = config('sms.unit_cost');
            $gatewayCharge = config('sms.gateway_charge', 0);

            $amount = (int) $request->amount;
            $smsCount = ceil($amount / $unitCost);
            $totalAmount = round($amount + $gatewayCharge, 2);
            
            $smsbuy = Smsbuy::create([
                'school_username' => $school_username,
                'payment_type' => null,
                'tran_id' => 'SMS' . strtoupper(Str::random(10)),
                'remark' => null,
                'payment_method' => null,
                'payment_status' => 0,
                'payment_status_message' => null,
                'bank_tran_id' => null,
                'amount' => $amount,
                'gateway_charge' => $gatewayCharge,
                'total_amount' => $totalAmount,
                'sms_count' => $smsCount,
                'unit_cost' => $unitCost,
                'payment_time' => null,
                'created_by' => $user->id,
            ]);

            DB::commit();

            return response()->json([
                'message' => 'SMS buy request created successfully',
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
