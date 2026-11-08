<?php
namespace App\Services\StudentService;

use App\Models\Enroll;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class RunningEnroll
{
    public function handle(Request $request, $school_username)
    {
       DB::beginTransaction();
      try {
         $enroll_group = $request->enroll_group;
         $runing_enroll_status = $request->runing_enroll_status;
         $user_auth = user();

             $query = Enroll::where('school_username',$school_username)
                 ->where('enroll_group',$enroll_group);

               $query_result=$query->get();

               foreach ($query_result as $row) {
                  $row->runing_enroll_status = $runing_enroll_status;  
                  $row->save();
               }

        DB::commit();
        return response()->json([
            'message' => 'Runing Enroll Status successfully',
        
        ], 200);

     } catch (\Exception $e) {
        DB::rollBack();
        return response()->json([
            'message' => 'Failed to Submit agent',
            'error'   => $e->getMessage(),
        ], 500);
     }

  }

   

   }
