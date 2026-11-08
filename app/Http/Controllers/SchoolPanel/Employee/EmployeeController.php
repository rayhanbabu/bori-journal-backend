<?php

namespace App\Http\Controllers\SchoolPanel\Employee;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

use App\Services\Employee\EmployeeService\EmployeeAdd;
use App\Services\Employee\EmployeeService\EmployeeList;
use App\Services\Employee\EmployeeService\EmployeeUpdate;
use App\Services\Employee\EmployeeService\EmployeeDelete;
use App\Services\Employee\EmployeeService\EmployeeProfileUpdate;


class EmployeeController extends Controller
{

    protected $EmployeeAdd;
    protected $EmployeeList;
    protected $EmployeeUpdate;
    protected $EmployeeDelete;
    protected $EmployeeProfileUpdate;


    public function __construct(EmployeeAdd $EmployeeAdd, EmployeeList $EmployeeList, EmployeeUpdate $EmployeeUpdate 
    , EmployeeDelete $EmployeeDelete, EmployeeProfileUpdate $EmployeeProfileUpdate)
    {
         $this->EmployeeAdd = $EmployeeAdd;
         $this->EmployeeList = $EmployeeList;
         $this->EmployeeUpdate = $EmployeeUpdate;
         $this->EmployeeDelete = $EmployeeDelete;
         $this->EmployeeProfileUpdate = $EmployeeProfileUpdate;
    }

  
     public function employee_add(Request $request,$school_username)
     {
          return $this->EmployeeAdd->handle($request,$school_username);
     }


     public function employee(Request $request,$school_username){
           return $this->EmployeeList->handle($request,$school_username);
     }

      public function employee_update(Request $request,$school_username, $id)
      {
          return $this->EmployeeUpdate->handle($request,$school_username,$id);
      }
   
 
       public function employee_delete(Request $request,$school_username, $id)
       {
           return $this->EmployeeDelete->handle($request ,$school_username , $id);
       }

       public function employee_profile_update(Request $request, $school_username)
       {
           return $this->EmployeeProfileUpdate->handle($request, $school_username);
       }

      
    
}
