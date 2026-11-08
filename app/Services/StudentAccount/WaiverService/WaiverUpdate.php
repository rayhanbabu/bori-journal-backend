<?php

namespace App\Services\StudentAccount\WaiverService;

use App\Models\Enroll;
use App\Models\Invoice;
use App\Models\Waiver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WaiverUpdate
{
    public function handle(Request $request, $school_username, $id)
    {
        $user_auth = user();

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
                'message' => 'Approved waiver cannot be updated',
            ], 400);
        }

        $validator = validator($request->all(), [
            'enroll_id' => 'required|integer|exists:enrolls,id',
            'waiver_amount' => 'required|integer|min:1',
            'desc' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

      

        $invoices = Invoice::where('school_username', $school_username)
            ->where('enroll_id', $request->enroll_id)
            ->where('payment_status', 0)
            ->orderBy('id', 'asc')
            ->get();

        if ($invoices->isEmpty()) {
            return response()->json([
                'message' => 'No unpaid invoice found for this enrollment',
            ], 400);
        }

        $invoiceTotal = $invoices->sum(function ($invoice) {
            return max(0, $invoice->total_amount - $invoice->partial_payment);
        });

        if ($request->waiver_amount > $invoiceTotal) {
            return response()->json([
                'message' => 'Waiver amount is greater than unpaid invoice total amount',
            ], 400);
        }

        DB::beginTransaction();
        try {
            $waiver->enroll_id = $request->enroll_id;
            $waiver->waiver_amount = $request->waiver_amount;
            $waiver->waiver_desc = $request->desc;
            $waiver->updated_by = $user_auth->id;
            $waiver->save();

            DB::commit();

            return response()->json([
                'message' => 'Data updated successfully',
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update waiver',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
