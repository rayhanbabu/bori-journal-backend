<?php

namespace App\Http\Controllers\SchoolPanel\Alumni;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

use App\Services\AlumniService\AlumniAdd;
use App\Services\AlumniService\AlumniList;
use App\Services\AlumniService\AlumniUpdate;
use App\Services\AlumniService\AlumniStatus;
use App\Services\AlumniService\AlumniDelete;
use App\Services\AlumniService\AlumniRegister;

class AlumniController extends Controller
{

    protected $alumniAdd;
    protected $alumniList;
    protected $alumniUpdate;
    protected $alumniStatus;
    protected $alumniDelete;
    protected $alumniRegister;


    public function __construct(AlumniAdd $alumniAdd, AlumniList $alumniList, AlumniUpdate $alumniUpdate, AlumniStatus $alumniStatus, AlumniDelete $alumniDelete, AlumniRegister $alumniRegister)
    {
        $this->alumniAdd = $alumniAdd;
        $this->alumniList = $alumniList;
        $this->alumniUpdate = $alumniUpdate;
        $this->alumniStatus = $alumniStatus;
        $this->alumniDelete = $alumniDelete;
        $this->alumniRegister = $alumniRegister;
    }


     public function alumni_register(Request $request, $school_username)
     {
         return $this->alumniRegister->handle($request, $school_username);
     }
  
     public function alumni_add(Request $request, $school_username)
     {
         return $this->alumniAdd->handle($request, $school_username);
     }

     public function alumni(Request $request ,$school_username){
           return $this->alumniList->handle($request , $school_username);
     }

      public function alumni_update(Request $request, $school_username, $id)
      {
          return $this->alumniUpdate->handle($request, $school_username, $id);
      }
   
      public function alumni_status(Request $request , $school_username)
       {
           return $this->alumniStatus->handle($request, $school_username);
       }
   

       public function alumni_delete(Request $request, $school_username, $id)
       {
           return $this->alumniDelete->handle($request, $school_username, $id);
       }




}
