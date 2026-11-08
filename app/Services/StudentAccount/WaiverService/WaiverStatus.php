<?php

namespace App\Services\StudentAccount\WaiverService;

use App\Models\Invoice;
use App\Models\Waiver;
use App\Models\Waiverinvoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WaiverStatus
{
    public function handle(Request $request, $school_username, $id)
    {
        $user_auth = user();

        $validator = validator($request->all(), [
            'waiver_status' => 'required|integer|in:0,1,5',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $waiver = Waiver::where('id', $id)
            ->where('school_username', $school_username)
            ->first();

        if (!$waiver) {
            return response()->json([
                'message' => 'Waiver not found',
            ], 404);
        }

        $status = (int) $request->waiver_status;

        // Pending or Rejected
        if ($status === 0 || $status === 5) {
            DB::beginTransaction();
            try {
                // Reverse approved waiver: restore invoice amounts and delete waiverinvoices
                if ($waiver->waiver_status == 1) {
                    $waiverinvoices = Waiverinvoice::where('school_username', $school_username)
                        ->where('waiver_id', $waiver->id)
                        ->get();

                    foreach ($waiverinvoices as $row) {
                        $invoice = Invoice::where('id', $row->invoice_id)
                            ->where('school_username', $school_username)
                            ->first();

                        if ($invoice) {
                            $invoice->waiver_amount = max(0, ($invoice->waiver_amount ?? 0) - $row->waiver_amount);
                            $invoice->total_amount = $invoice->total_amount + $row->waiver_amount;
                            $invoice->updated_by = $user_auth->id;
                            $invoice->save();
                        }
                    }

                    Waiverinvoice::where('school_username', $school_username)
                        ->where('waiver_id', $waiver->id)
                        ->delete();

                    $waiver->waiver_approved_by = null;
                    $waiver->waiver_approved_at = null;
                }

                $waiver->waiver_status = $status;
                $waiver->updated_by = $user_auth->id;
                $waiver->save();

                DB::commit();

                return response()->json([
                    'message' => $status === 0 ? 'Waiver set to pending' : 'Waiver rejected successfully',
                    'data' => $waiver,
                ], 200);
            } catch (\Exception $e) {
                DB::rollBack();

                return response()->json([
                    'message' => 'Failed to update waiver status',
                    'error' => $e->getMessage(),
                ], 500);
            }
        }

        // Approved
        if ($waiver->waiver_status == 1) {
            return response()->json([
                'message' => 'Waiver is already approved',
            ], 400);
        }

        $invoices = Invoice::where('school_username', $school_username)
            ->where('enroll_id', $waiver->enroll_id)
            ->where('payment_status', 0)
            ->orderBy('id', 'desc')
            ->get();

        if ($invoices->isEmpty()) {
            return response()->json([
                'message' => 'No unpaid invoice found for this enrollment',
            ], 400);
        }

        $invoiceTotal = $invoices->sum(function ($invoice) {
            return max(0, $invoice->total_amount - $invoice->partial_payment);
        });

        if ($waiver->waiver_amount > $invoiceTotal) {
            return response()->json([
                'message' => 'Waiver amount is greater than unpaid invoice total amount',
            ], 400);
        }

        DB::beginTransaction();
        try {
            $remaining = (int) $waiver->waiver_amount;

            foreach ($invoices as $invoice) {
                if ($remaining <= 0) {
                    break;
                }

                $dueAmount = max(0, $invoice->total_amount - $invoice->partial_payment);
                if ($dueAmount <= 0) {
                    continue;
                }

                $applyAmount = min($remaining, $dueAmount);

                Waiverinvoice::create([
                    'school_username' => $school_username,
                    'waiver_id' => $waiver->id,
                    'invoice_id' => $invoice->id,
                    'waiver_amount' => $applyAmount,
                ]);

                $invoice->waiver_amount = ($invoice->waiver_amount ?? 0) + $applyAmount;
                $invoice->total_amount = $invoice->total_amount - $applyAmount;
                $invoice->save();

                $remaining -= $applyAmount;
            }

            $waiver->waiver_status = 1;
            $waiver->waiver_approved_by = $user_auth->id;
            $waiver->waiver_approved_at = now();
            $waiver->updated_by = $user_auth->id;
            $waiver->save();

            DB::commit();

            return response()->json([
                'message' => 'Waiver approved successfully',
                'data' => $waiver->load('waiverinvoices'),
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Failed to approve waiver',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
