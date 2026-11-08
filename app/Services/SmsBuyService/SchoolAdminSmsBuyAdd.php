<?php

namespace App\Services\SmsBuyService;

use App\Models\School;
use App\Models\Smsbuy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SchoolAdminSmsBuyAdd
{
    public function handle(Request $request, $school_username)
    {
        DB::beginTransaction();

        try {
            $user = user();

            if ($user->user_role->role_type !== 'School' || $user->username !== $school_username) {
                return response()->json([
                    'message' => 'Only school can buy SMS from this endpoint',
                ], 403);
            }

            $request->validate([
                'amount' => 'required|integer|min:50|max:10000',
            ]);

            $school = School::where('school_username', $school_username)->first();

            if (!$school || $school->sms_access !== 'Yes') {
                return response()->json(['message' => 'SMS not active'], 403);
            }

            $unitCost = config('sms.unit_cost');
            $gatewayCharge = config('sms.gateway_charge', 0);

            $amount = (int) $request->amount;
            $smsCount = (int) ceil($amount / $unitCost);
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
                'data' => $smsbuy,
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
