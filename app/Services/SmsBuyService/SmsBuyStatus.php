<?php

namespace App\Services\SmsBuyService;

use App\Models\Smsbuy;
use App\Models\School;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SmsBuyStatus
{
    public function handle(Request $request, $id)
    {
        try {
            $user = user();

            $validator = validator($request->all(), [
                'payment_status' => 'required|integer|in:0,1',
                'remark' => 'required|string|max:255',
                'payment_type' => 'required|string|in:cash,bank_transfer,online',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

            $smsbuy = Smsbuy::findOrFail($id);

            if ((int) $smsbuy->payment_status === 1 && $smsbuy->payment_time) {
                $lockTime = Carbon::parse($smsbuy->payment_time)->addMinutes(30);

                if (now()->greaterThanOrEqualTo($lockTime)) {
                    return response()->json([
                        'message' => 'Paid SMS buy cannot be changed after 30 minutes',
                    ], 400);
                }
            }

            $school = School::where('school_username', $smsbuy->school_username)->first();

            if (!$school) {
                return response()->json([
                    'message' => 'School not found',
                ], 404);
            }

            DB::beginTransaction();

            $previousStatus = (int) $smsbuy->payment_status;
            $newStatus = (int) $request->payment_status;

            if ($previousStatus !== $newStatus) {

            $smsbuy->payment_status = $newStatus;
            $smsbuy->payment_type = $request->payment_type;
            $smsbuy->remark = $request->remark;
            $smsbuy->payment_time = $newStatus == 1 ? now() : null;
            $smsbuy->date = $newStatus == 1 ? date('Y-m-d') : null;
            $smsbuy->year = $newStatus == 1 ? date('Y') : null;
            $smsbuy->month = $newStatus == 1 ? date('m') : null;
            $smsbuy->day = $newStatus == 1 ? date('d') : null;
            $smsbuy->updated_by = $user->id;
            $smsbuy->save();

            
                if ($newStatus == 1) {
                    $school->total_sms += $smsbuy->sms_count;
                    $school->available_sms += $smsbuy->sms_count;
                } else {
                    $school->total_sms -= $smsbuy->sms_count;
                    $school->available_sms -= $smsbuy->sms_count;
                }

                $school->save();
            }

            DB::commit();

            return response()->json([
                'message' => 'SMS buy payment status updated successfully',
                'data' => $smsbuy->fresh(),
            ], 200);
        } catch (\Exception $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }

            return response()->json([
                'message' => 'Failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
