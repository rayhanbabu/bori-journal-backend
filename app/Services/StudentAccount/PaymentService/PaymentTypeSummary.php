<?php

namespace App\Services\StudentAccount\PaymentService;

use App\Models\Payment;
use App\Models\Enroll;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentTypeSummary

{ 
    public function handle(Request $request,$school_username)
     {


            
                 $query = Payment::query();
                 $query->where('school_username', $school_username);
                 $query->where('payment_status', 1); 
              
              
               if($request->filled('sessionyear_id')){
                    $query->whereHas('enroll', function ($q) use ($request) {
                         $q->where('sessionyear_id', $request->sessionyear_id);
                    });
                }
       
              


                $query->select(
                    'payments.payment_type',
                     DB::raw('COUNT(payments.id) as total_transaction'),
                     DB::raw('SUM(payments.amount) as amount'),
                 )
                ->groupBy('payments.payment_type'); 
 
                $result = $query->get();

                return response()->json([
                    'data' => $result,
                   
                ]);

         }


         
}
