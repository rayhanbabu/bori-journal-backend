<?php

namespace App\Http\Controllers\SchoolPanel\Setting;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Services\Setting\UniversityService\UniversityAdd;
use App\Services\Setting\UniversityService\UniversityList;
use App\Services\Setting\UniversityService\UniversityUpdate;
use App\Services\Setting\UniversityService\UniversityDelete;

class UniversityController extends Controller
{

    protected $UniversityAdd;
    protected $UniversityList;
    protected $UniversityUpdate;
    protected $UniversityDelete;


    public function __construct(UniversityAdd $UniversityAdd, UniversityList $UniversityList, UniversityUpdate $UniversityUpdate, UniversityDelete $UniversityDelete)
    {
         $this->UniversityAdd = $UniversityAdd;
         $this->UniversityList = $UniversityList;
         $this->UniversityUpdate = $UniversityUpdate;
         $this->UniversityDelete = $UniversityDelete;
    }


     public function university_add(Request $request,$school_username)
     {
          return $this->UniversityAdd->handle($request,$school_username);
     }

     public function university(Request $request,$school_username){
           return $this->UniversityList->handle($request,$school_username);
     }

      public function university_update(Request $request,$school_username, $id)
      {
          return $this->UniversityUpdate->handle($request,$school_username,$id);
      }


       public function university_delete(Request $request,$school_username, $id)
       {
           return $this->UniversityDelete->handle($request ,$school_username , $id);
       }

}
