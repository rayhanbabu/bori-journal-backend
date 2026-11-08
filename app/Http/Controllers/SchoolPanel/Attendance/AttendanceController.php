<?php

namespace App\Http\Controllers\SchoolPanel\Attendance;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

use App\Services\Attendance\AttendanceService\AttendanceAdd;
use App\Services\Attendance\AttendanceService\AttendanceList;
use App\Services\Attendance\AttendanceService\AttendanceUpdate;
use App\Services\Attendance\AttendanceService\AttendanceDelete;
use App\Services\Attendance\AttendanceService\AttendanceFinalSubmission;

use App\Models\Classdate;




class AttendanceController extends Controller
{

    protected $AttendanceAdd;
    protected $AttendanceList;
    protected $AttendanceUpdate;
    protected $AttendanceDelete;
    protected $AttendanceFinalSubmission;
   

    public function __construct(AttendanceAdd $AttendanceAdd, AttendanceList $AttendanceList, AttendanceUpdate $AttendanceUpdate,
     AttendanceDelete $AttendanceDelete, AttendanceFinalSubmission $AttendanceFinalSubmission)
    {
         $this->AttendanceAdd = $AttendanceAdd;
         $this->AttendanceList = $AttendanceList;
         $this->AttendanceUpdate = $AttendanceUpdate;
         $this->AttendanceDelete = $AttendanceDelete;
         $this->AttendanceFinalSubmission = $AttendanceFinalSubmission;
    }

    public function attendance_add(Request $request,$school_username)
    {
        return $this->AttendanceAdd->handle($request,$school_username);
    }


     public function attendance(Request $request,$school_username){
           return $this->AttendanceList->handle($request,$school_username);
     }

      public function attendance_update(Request $request,$school_username)
      {
          return $this->AttendanceUpdate->handle($request,$school_username);
      }
   
 
       public function attendance_delete(Request $request,$school_username, $id)
       {
           return $this->AttendanceDelete->handle($request ,$school_username , $id);
       }



     public function attendance_final_submission(Request $request,$school_username)
       {
           return $this->AttendanceFinalSubmission->handle($request ,$school_username);
       }

  
}
