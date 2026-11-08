<?php

namespace App\Services\StudentAccount\PaymentService;

use App\Models\Payment;
use App\Models\Invoice;
use App\Models\Enroll;
use App\Models\Paymentinvoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentAdd
{
    public function handle(Request $request)
    {
        $user_auth = user();
        $school_username = $request->school_username;

        $validator = validator($request->all(), [
            'amount' => 'required|integer',
            'sessionyear_id' => 'required|integer|exists:sessionyears,id',
            'programyear_id' => 'required|integer|exists:programyears,id',
            'level_id' => 'required|integer|exists:levels,id',
            'faculty_id' => 'required|integer|exists:faculties,id',
            'department_id' => 'required|integer|exists:departments,id',
            'section_id' => 'required|integer|exists:sections,id',
            'invoice_id' => 'required|array',
            'invoice_id.*' => 'integer|exists:invoices,id',
            'collection_type' => 'required',
            'payment_type' => 'required|in:cash,bank_transfer,online',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        $enrollment = Enroll::where([
            ['school_username', $school_username],
            ['sessionyear_id', $request->sessionyear_id],
            ['programyear_id', $request->programyear_id],
            ['level_id', $request->level_id],
            ['faculty_id', $request->faculty_id],
            ['department_id', $request->department_id],
            ['section_id', $request->section_id],
            ['student_id', $request->student_id],
        ])->first();

        if (!$enrollment) {
            return response()->json([
                'message' => 'No students found for the given criteria',
            ], 400);
        }

        $invoice_ids = array_values(array_unique(array_filter(
            is_array($request->invoice_id) ? $request->invoice_id : [$request->invoice_id]
        )));

        if ($request->collection_type == 'Full') {
            $invoice_sum = 0;

            foreach ($invoice_ids as $invoice_id) {
                $invoice = Invoice::find($invoice_id);

                if (!$invoice) {
                    return response()->json([
                        'message' => 'Invoice not found: ' . $invoice_id,
                    ], 400);
                }

                if ($invoice->payment_status != 0 || $invoice->partial_payment > 0) {
                    return response()->json([
                        'message' => 'Invoice already paid or partially paid: ' . $invoice_id,
                    ], 400);
                }

                $invoice_sum += $invoice->total_amount;
            }

            $invoice_total = $invoice_sum;
        } else {
            if (count($invoice_ids) != 1) {
                return response()->json([
                    'message' => 'Please select one invoice for partial payment',
                ], 400);
            }

            $single_invoice = Invoice::find($invoice_ids[0]);

            if (!$single_invoice) {
                return response()->json([
                    'message' => 'Invoice not found: ' . $invoice_ids[0],
                ], 400);
            }

            if ($single_invoice->payment_status == 1) {
                return response()->json([
                    'message' => 'Invoice already paid',
                ], 400);
            }

            if (($single_invoice->total_amount - $single_invoice->partial_payment) < $request->amount) {
                return response()->json([
                    'message' => 'Partial payment amount is greater than invoice amount',
                ], 400);
            }

            $invoice_total = $request->amount;
        }

        DB::beginTransaction();
        try {
            if ($request->collection_type == 'Full') {
                Invoice::whereIn('id', $invoice_ids)->update([
                    'payment_status' => 1,
                    'updated_by' => $user_auth->id,
                ]);
            } else {
                $single_invoice = Invoice::lockForUpdate()->find($invoice_ids[0]);

                $single_invoice->partial_payment = $single_invoice->partial_payment + $request->amount;
                $single_invoice->payment_status = ($single_invoice->total_amount - $single_invoice->partial_payment) == 0 ? 1 : 0;
                $single_invoice->updated_by = $user_auth->id;
                $single_invoice->save();
            }

            $gateway_charge = 0;
            $total_amount = $invoice_total + $gateway_charge;

            $Payment = new Payment();
            $Payment->school_username = $request->school_username;
            $Payment->enroll_id = $enrollment->id;
            $Payment->collection_type = $request->collection_type;
            $Payment->tran_id = Str::random(10);
            $Payment->payment_status = 1;
            $Payment->amount = $invoice_total;
            $Payment->total_amount = $total_amount;
            $Payment->gateway_charge = $gateway_charge;
            $Payment->payment_type = $request->payment_type;
            $Payment->date = date('Y-m-d');
            $Payment->year = date('Y');
            $Payment->month = date('m');
            $Payment->day = date('d');
            $Payment->created_by = $user_auth->id;
            $Payment->save();

            foreach ($invoice_ids as $invoice_id) {
                Paymentinvoice::create([
                    'school_username' => $school_username,
                    'invoice_id' => $invoice_id,
                    'payment_id' => $Payment->id,
                ]);
            }

            DB::commit();

            return response()->json([
                'message' => 'Data added successfully',
                'data' => $Payment,
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Failed to Add ',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
