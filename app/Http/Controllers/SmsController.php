<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\School;
use App\Models\Student;
use App\Models\Sms;
use Illuminate\Support\Facades\DB;
use App\Models\Enroll;
use App\Models\Employee;
use App\Jobs\SendSmsJob;
use Illuminate\Support\Facades\DB;





class SmsController extends Controller
{

 
 public function sms_log(Request $request)
     {
         $query = Sms::query();
         $query->with('student:id,english_name,user_id','school:id,school_username,english_name,full_address,eiin');
       
         $filters = [
            'viewById' => 'id',
            'school_username' => 'school_username',
            'sms_category' => 'sms_category',
            'student_id' => 'student_id',
            'date' => 'date',
            'phone_number' => 'phone_number',
        ];

      foreach ($filters as $requestKey => $dbColumn) {
         if (is_int($requestKey)) $requestKey = $dbColumn;
         if ($request->filled($requestKey)) {
             $query->where($dbColumn, $request->$requestKey);
          }
       }
   
      if ($request->has('search')) {
          $search = $request->search;
          $query->where(function ($q) use ($search) {
               $q->where('message', 'like', "%$search%")
                  ->orWhere('date', 'like', "%$search%")
                  ->orWhere('student_id', 'like', "%$search%")
                  ->orWhere('phone_number', 'like', "%$search%");
              });
         }

      
        $sortField = $request->get('sortField', 'id');
        $sortDirection = $request->get('sortDirection', 'asc');
        $query->orderBy($sortField, $sortDirection);

        $perPage = (int) $request->input('perPage', 10);
        $page = (int) $request->input('page', 1);
       
        $result = $query->paginate($perPage, ['*'], 'page', $page);

        return response()->json([
             'data' => $result->items(),
             'total' => $result->total(),
             'per_page' => $result->perPage(),
             'current_page' => $result->currentPage(),
             'last_page' => $result->lastPage(),
        ]);
        
     }



     public function sms_add(Request $request)
        {
        DB::beginTransaction();
         try {
            $user_auth = user();
            $school_username = $request->school_username;
            $school=School::where('school_username',$school_username)->first();

            $validator = validator($request->all(),[     
                  'sms_category' => 'required|in:Single,Employee,Student', 
                  'message' => 'required|string|max:310',
             ]);

         

            if($validator->fails()) {
                return response()->json([
                     'message' => 'Validation failed',
                     'errors' => $validator->errors(),
                 ], 422);
              }


              if($school->sms_access != "Yes"){
                    return response()->json([
                       'message' => 'SMS service is not active for this school',
                   ], 403);
               }

             $sms_category = $request->sms_category;
             $length = strlen($request->message);
             $parts = ceil($length / 155);

            if($sms_category == 'Student'){
                 $student_validator = validator($request->all(),[     
                          'sessionyear_id' => 'required|integer|exists:sessionyears,id',
                          'programyear_id' => 'required|integer|exists:programyears,id',
                          'level_id' => 'required|integer|exists:levels,id',
                          'faculty_id' => 'required|integer|exists:faculties,id',
                          'department_id' => 'required|integer|exists:departments,id',
                          'section_id' => 'required|integer|exists:sections,id',       
                 ]);

                if($student_validator->fails()) {
                    return response()->json([
                         'message' => 'Validation failed',
                         'errors' => $student_validator->errors(),
                     ], 422);
                  }

                 $student=Enroll::where('school_username',$school_username)
                     ->where('sessionyear_id',$request->sessionyear_id)
                     ->where('programyear_id',$request->programyear_id)
                     ->where('level_id',$request->level_id)
                     ->where('faculty_id',$request->faculty_id)
                     ->where('department_id',$request->department_id)
                     ->where('section_id',$request->section_id)
                     ->where('enroll_status',1)

                     ->with('user:id,name,phone')
                     ->get();

                    if($student->isEmpty()){
                       return response()->json([
                           'message' => 'Student not found in this school',
                       ], 400);
                   }

                 
                 // Send SMS
                 foreach ($student as $row) {
                     sms_send($row->user->phone, $request->message);

                 // Log SMS
                  $sms=Sms::create([
                    'school_username' => $row->school_username,
                    'student_id' => $row->student_id,
                    'phone_number' => $row->user->phone,
                    'message' => $request->message,
                    'date' => date('Y-m-d'),
                    'year' => date('Y'),
                    'month' => date('m'),
                    'day' => date('d'),
                    'created_by' => $user_auth->id,
                    'count' => $parts,
                    'length' => $length,
                    'sms_category' => 'Student',
                   ]);
               }

             }else if($sms_category == 'Single'){
                    $phone_number = $request->phone;

                    if(!$phone_number){
                        return response()->json([
                            'message' => 'Phone number is required for Single SMS',
                        ], 422);
                    }

                   sms_send($phone_number, $request->message);

                   

                    // Log SMS
                    $sms=Sms::create([
                        'school_username' => $school_username,
                        'phone_number' => $phone_number,
                        'message' => $request->message,
                        'date' => date('Y-m-d'),
                        'year' => date('Y'),
                        'month' => date('m'),
                        'day' => date('d'),
                         'count' => $parts,
                         'length' => $length,
                        'created_by' => $user_auth->id,
                        'sms_category' => 'Single',
                    ]);

                }else if($sms_category == 'Employee'){

                     $employee=Employee::where('school_username',$school_username)
                     ->whereHas('user', function ($q) {
                         $q->where('status', 1); // Only active employees
                     })
                     ->with('user:id,name,phone,status')
                     ->get();

                        if($employee->isEmpty()){
                       return response()->json([
                           'message' => 'Employee not found in this school',
                       ], 400);
                   }

                 
                 

                

                 // Send SMS
                 foreach ($employee as $row) {
                     sms_send($row->user->phone, $request->message);

                 // Log SMS
                  $sms=Sms::create([
                    'school_username' => $row->school_username,
                    'employee_id' => $row->id,
                    'phone_number' => $row->user->phone,
                    'message' => $request->message,
                    'date' => date('Y-m-d'),
                    'year' => date('Y'),
                    'month' => date('m'),
                    'day' => date('d'),
                    'created_by' => $user_auth->id,
                    'count' => $parts,
                    'length' => $length,
                    'sms_category' => 'Employee',
                   ]);
               }

                }
                 DB::commit();

                 return response()->json([
                      'message' => 'SMS sent successfully',
                    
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
