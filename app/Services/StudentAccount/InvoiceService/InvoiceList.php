<?php

namespace App\Services\StudentAccount\InvoiceService;

use App\Models\Invoice;
use App\Models\Enroll;
use Illuminate\Http\Request;
use App\Http\Resources\InvoiceResource;

class InvoiceList
{
   
   public function handle(Request $request,$school_username)
     {
         $query = Invoice::query();  
         $query->where('school_username', $school_username);
         $query->whereHas('enroll', function ($q) use ($request) {
             $q->where('enroll_status', 1);
         });
        $query->with([
           'student','feetype:id,feetype_name', 
           'enroll.sessionyear:id,sessionyear_name',
           'enroll.programyear:id,programyear_name',
           'enroll.level:id,level_name',
           'enroll.faculty:id,faculty_name',
           'enroll.department:id,department_name',
           'enroll.section:id,section_name',
        ]);
     

       $query->whereHas('enroll', function ($q) use ($request) {
                 $filterFields = [
                    'sessionyear_id',
                    'programyear_id',
                    'level_id',
                    'faculty_id',
                    'department_id',
                    'section_id',
                    'student_id',
                    'payment_status',
                    'roll',
                    'enroll_id',
                ];

                foreach ($filterFields as $field) {
                    if ($request->filled($field)) {
                        $q->where($field, $request->$field);
                    }
                }
            });


          if($request->has('viewById')) {
                $query->where('id', $request->viewById);
           }

           if($request->has('feetype_id')) {
                $query->where('feetype_id', $request->feetype_id);
           }

           if ($request->filled('date')) {
                $query->whereDate('date', $request->date);
           }

           if ($request->filled('date_from')) {
                $query->whereDate('date', '>=', $request->date_from);
           }

           if ($request->filled('date_to')) {
                $query->whereDate('date', '<=', $request->date_to);
           }

           if($request->has('waiver_request_by')) {
                $query->where('waiver_request_by', '>', 0);
           }


           if($request->has('waiver_approved_status')) {
                $query->where('waiver_approved_status', $request->waiver_approved_status);
           }

         

       if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
               $q->where('amount', 'like', "%$search%")
                   ->orWhere('desc', 'like', "%$search%")
                   ->orWhereHas('enroll', function ($q) use ($search) {
                       $q->where('sessionyear_id', 'like', "%$search%")
                         ->orWhere('student_id', 'like', "%$search%")
                           ->orWhere('roll', 'like', "%$search%")
                        ->orWhereHas('student', function ($q) use ($search) {
                        $q->where('english_name', 'like', "%$search%");
                        $q->orWhere('bangla_name', 'like', "%$search%");
                        });
                   });
             });
        }
  


        $sortField = $request->get('sortField', 'id');
        $sortDirection = $request->get('sortDirection', 'asc');
        $query->orderBy($sortField, $sortDirection);

        $perPage = (int) $request->input('perPage', 20);
        $page = (int) $request->input('page', 1);

        $result = $query->paginate($perPage, ['*'], 'page', $page);

        if ($request->has('student_id')) {
               $total_row_amount=$result->sum('total_amount');
        }else{
              $total_row_amount=0;
          }

        return response()->json([
            'data' =>$result->items(),
            'total' => $result->total(),
            'per_page' => $result->perPage(),
            'current_page' => $result->currentPage(),
            'last_page' => $result->lastPage(),
            'total_amount_row' => $total_row_amount,
        ]);
    }
}
