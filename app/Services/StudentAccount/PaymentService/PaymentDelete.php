<?php

namespace App\Services\StudentAccount\PaymentService;

use App\Models\Payment;
use App\Models\Invoice;
use App\Models\Paymentinvoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentDelete
{
    public function handle(Request $request, $school_username, $id)
    {
        $validator = validator($request->all(), [
            'student_id' => 'required|integer|exists:students,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $payment = Payment::with('enroll:id,student_id')
            ->where('id', $id)
            ->where('school_username', $school_username)
            ->first();

        if (!$payment) {
            return response()->json([
                'message' => 'Payment not found',
            ], 404);
        }

        if ((int) $payment->enroll?->student_id !== (int) $request->student_id) {
            return response()->json([
                'message' => 'student_id does not match this payment',
            ], 403);
        }

        if ($payment->payment_type === 'online') {
            return response()->json([
                'message' => 'Payment not deleted because it is an online payment',
            ], 400);
        }

        if ($payment->collection_type !== 'Full') {
            return response()->json([
                'message' => 'Payment not deleted because it is not full payment',
            ], 400);
        }

        DB::beginTransaction();
        try {
            $paymentinvoices = Paymentinvoice::where('school_username', $school_username)
                ->where('payment_id', $payment->id)
                ->get();

            foreach ($paymentinvoices as $row) {
                $invoice = Invoice::where('id', $row->invoice_id)
                    ->where('school_username', $school_username)
                    ->first();

                if ($invoice) {
                    $invoice->payment_status = 0;
                    $invoice->save();
                }
            }

            Paymentinvoice::where('school_username', $school_username)
                ->where('payment_id', $payment->id)
                ->delete();

            $payment->delete();

            DB::commit();

            return response()->json([
                'message' => 'Payment and related invoices deleted successfully',
                'data' => $payment,
                'paymentinvoices' => $paymentinvoices,
            ], 200);
        } catch (\Exception $e) {
            DB::rollback();

            return response()->json([
                'message' => 'Failed to delete payment',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
