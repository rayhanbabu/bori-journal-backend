<?php
namespace App\Http\Controllers\StudentPanel;


use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use App\Models\School;
use App\Models\Student;
use App\Models\Employee;
use App\Models\Section;
use App\Models\Balance;
use App\Models\Mark;
use App\Models\Enroll;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Models\Paymentinvoice;
use Illuminate\Support\Facades\Validator;



class StudentInvoiceController extends Controller
{

 

    public function student_payment(Request $request, $school_username, $student_id)
    {

              $student = Student::with('enroll')->with('user')->where('school_username', $school_username)
               ->where('id', $student_id)->first();

               if (!$student) {
                     return response()->json(['status' => 'error', 'message' => 'Student not found'], 400);
               }

               $school= School::where('school_username', $school_username)->first();
               if ($school->payment_online_access != 'Yes') {
                   return response()->json(['status' => 'error', 'message' => 'Online payment is not allowed for this Institution'], 400);
               }

               $invoice_id = $request->input('invoice_id', '');
               $valid_ids = array_values(array_filter(explode('-', $invoice_id), 'is_numeric'));

               $invoices = Invoice::whereIn('id', $valid_ids)
                    ->where('school_username', $school_username)
                    ->where('payment_status', 0)
                    ->whereHas('enroll', function($query) use ($student_id) {
                        $query->where('student_id', $student_id);
                    })
                    ->get();

               
               if ($invoices->isEmpty()) {
                   return response()->json(['status' => 'error', 'message' => 'No valid invoices found for payment'], 400);
               }

               $total_amount = $invoices->sum('total_amount');
               $invoice_ids = $invoices->pluck('id')->toArray();

               return $this->initiatePayment($invoice_ids, $total_amount, $student, $school);
      }


     private function initiatePayment( $invoice_ids, $total_amount, $student, $school)
         {

                     $tran_id =  Str::random(10);
                     $data = $student;
                     $currency = "BDT"; //aamarPay support Two type of currency USD & BDT


                     $increase = $total_amount * 0.02; 
                     $amount = $total_amount + $increase;

                    $url ='https://secure.aamarpay.com/jsonpost.php';
                    $store_id ='eduancova';
                    $signature_key ='300461b3f4368e9341720cc131f230bd';

                    //  $url ='https://sandbox.aamarpay.com/jsonpost.php';
                    //  $store_id ='aamarpaytest';
                    //  $signature_key ='dbb74894e82415a2f7ff0ec3a97e4183';
               
                    $curl = curl_init();

                    curl_setopt_array($curl, array(
                    CURLOPT_URL => $url,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_ENCODING => '',
                    CURLOPT_MAXREDIRS => 10,
                    CURLOPT_TIMEOUT => 0,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,

                    CURLOPT_CUSTOMREQUEST => 'POST',
                    CURLOPT_POSTFIELDS => '{
                    "store_id": "' . $store_id . '",
                    "tran_id": "' . $tran_id . '",
                    "success_url": "' . route('amarpay_success') . '",
                    "fail_url": "' . route('amarpay_fail') . '",
                    "cancel_url": "' . route('amarpay_cancel') . '",
                    "amount": "' . $amount . '",
                    "currency": "' . $currency . '",
                    "signature_key": "' . $signature_key . '",
                    "desc": "Invoice ID: ' . implode(',', $invoice_ids) . '",
                    "cus_name": "' . $data->user->name . '",
                    "cus_email": "' . $data->user->email . '",
                    "cus_add1": "' . ($data->user->zone_id ?? 'Dhaka') . '",
                    "cus_add2": "DU",
                    "cus_city": "' . ($data->user->zone_id ?? 'Dhaka') . '",
                    "cus_state": "' . ($data->user->zone_id ?? 'Dhaka') . '",
                    "cus_postcode": "1206",
                    "cus_country": "Bangladesh",
                    "cus_phone": "' . $data->user->phone . '",
                    "opt_a":"' . implode(',', $invoice_ids) . '" ,
                    "opt_b": "' . $tran_id . '" ,
                    "opt_c": "' . $increase . '",
                    "opt_d": "' . $data->english_name . '",
                    "type": "json"
               }',
                    CURLOPT_HTTPHEADER => array(
                         'Content-Type: application/json'
                    ),
                    ));

                    $response = curl_exec($curl);

                    curl_close($curl);
                    //dd($response);
               

                    $responseObj = json_decode($response);

                    if (isset($responseObj->payment_url) && !empty($responseObj->payment_url)) {

                    $paymentUrl = $responseObj->payment_url;
                    // dd($paymentUrl);
                    return redirect($paymentUrl);
                    } else {
                    echo $response;
                    }
        }





         public function amarpay_success(Request $request)
               {
                    DB::beginTransaction();
                    try {
                   $request_id= $request->mer_txnid;

                         $success_url ='https://secure.aamarpay.com/api/v1/trxcheck/request.php';
                         $store_id ='eduancova';
                         $signature_key ='300461b3f4368e9341720cc131f230bd';

                    //  $success_url ='https://sandbox.aamarpay.com/api/v1/trxcheck/request.php';
                    //  $store_id ='aamarpaytest';
                    //  $signature_key ='dbb74894e82415a2f7ff0ec3a97e4183';

                    $url =$success_url.'?request_id='.$request_id.'&store_id='.$store_id.'&signature_key='.$signature_key.'&type=json';
                    
                    $curl = curl_init();

                    curl_setopt_array($curl, array(
                    CURLOPT_URL => $url,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_ENCODING => '',
                    CURLOPT_MAXREDIRS => 10,
                    CURLOPT_TIMEOUT => 0,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                    CURLOPT_CUSTOMREQUEST => 'GET',
                    ));

                    $response = curl_exec($curl);

                    curl_close($curl);
                   // echo $response;

                      //database working part 
                    $success = json_decode($response, true);
                     // dd($success['status_code']);


                    $payment_date = date('Y-m-d', strtotime($success['date_processed']));
                    $payment_day = date('d', strtotime($success['date_processed']));
                    $payment_month = date('n', strtotime($success['date_processed']));
                    $payment_year = date('Y', strtotime($success['date_processed']));


                      //  $invoice_ids = array_filter(explode(',', $success['opt_a']));
                       $invoice_ids = array_filter(array_map('intval', explode(',', $success['opt_a'])));

                       Invoice::whereIn('id', $invoice_ids)->update([
                           'payment_status' => 1,
                        ]); 

                        $first_invoice = Invoice::whereIn('id', $invoice_ids)->first();

                         $Payment = new Payment();
                         $Payment->school_username = $first_invoice->school_username;
                         $Payment->enroll_id = $first_invoice->enroll_id;
                         $Payment->payment_group=$first_invoice->invoice_group;
                         $Payment->collection_type = "Full";
                         $Payment->tran_id = $success['opt_b'];
                         $Payment->payment_status = 1;
                         $Payment->amount = $success['amount']-$success['opt_c'];
                         $Payment->total_amount = $success['amount'];
                         $Payment->gateway_charge = $success['opt_c'];
                         $Payment->payment_type = 'online';
                         $Payment->payment_method = $success['payment_type'];
                         $Payment->date =$payment_date;
                         $Payment->year = $payment_year;
                         $Payment->month = $payment_month;
                         $Payment->day = $payment_day; 
                         $Payment->save();

                         // Insert payment-invoice mapping
                         $payment_invoices = [];
                         foreach ($invoice_ids as $invoice_id) {
                              $payment_invoices[] = [
                                   'school_username' => $first_invoice->school_username,
                                   'invoice_id'      => $invoice_id,
                                   'payment_id'      => $Payment->id,
                              ];
                         }

                         Paymentinvoice::insert($payment_invoices);

                    DB::commit();
                   
                   // dd($first_invoice);
                   //  return 'Payment successful! Your payment has been processed successfully.';
                   //    return view('success');
                       return redirect('https://ancovaedu.vercel.app/payment-history?status=1');

                } catch (\Exception $e) {
                     DB::rollback();
                    // Log the error message
                    \Log::error('Payment processing error: ' . $e->getMessage());
                    return "Something Error. please try again". $e->getMessage();
                }


         }



     public function amarpay_fail(Request $request){
       try {
                $fail = $request;
                    return redirect('https://ancovaedu.vercel.app/payment-history?status=0');
         } catch (Exception $e) {
             return "Something Error. please try again";
         }
      }


     public function amarpay_cancel()
       {
           return redirect('https://ancovaedu.vercel.app/payment-history?status=0');
      }





}