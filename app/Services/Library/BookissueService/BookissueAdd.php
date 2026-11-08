<?php

namespace App\Services\Library\BookissueService;

use App\Models\Bookissue;
use App\Models\Student;
use App\Models\Employee;
use App\Models\Booklist;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Exception;
use Illuminate\Validation\Rule;

class BookissueAdd
{
    public function handle(Request $request,$school_username)
    {

        DB::beginTransaction();
        try {
            $validator = validator($request->all(), [
                'user_type' => 'required|in:Student,Employee',
                'student_id' => 'required_if:user_type,Student',
                'employee_id' => 'required_if:user_type,Employee',
                'booklist_id' => 'required|exists:booklists,id',  
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Validation failed',
                    'errors' => $validator->errors(),
                ], 422);
            }

    
            $user_auth =user();

            if($request->user_type=='Student'){
                $user=Student::find($request->student_id);
            }
            if($request->user_type=='Employee'){
                $user=Employee::find($request->employee_id);
            }

            $date = date("Y-m-d");
            $days=5; //default 5 days
            $provide_date=date('Y-m-d',strtotime("+".$days."day"));

            $book_check=Bookissue::where('school_username',$school_username)
                         ->where('booklist_id',$request->booklist_id)
                         ->where('issue_status','Issued')
                         ->first();
        
            if($book_check){
                return response()->json([
                    'message' => 'This book is already issued',
                ], 400);
            }
            
            $model = new Bookissue();
            $model->school_username = $school_username;
            $model->user_id = $user->user_id;
            if($request->user_type=='Student'){
                $model->student_id = $request->student_id;
            }
            if($request->user_type=='Employee'){
                $model->employee_id = $request->employee_id;
            }
            $model->booklist_id = $request->booklist_id;
            $model->issue_date =$date;
            $model->provide_date =$provide_date;
            $model->issue_status = 'Issued';
            $model->created_by = $user_auth->id; 
            $model->save();

            $booklist=Booklist::find($request->booklist_id);
            $booklist->status='Issued';
            $booklist->save();

            DB::commit();

            return response()->json([
                  'message' => 'Data added successfully',
              ], 200);

         } catch (\Exception $e) {
              DB::rollback();
           
              return response()->json([
                  'message' => 'Failed to Add ',
                  'error' => $e->getMessage(),
              ], 500);
        }
    }

 
}
