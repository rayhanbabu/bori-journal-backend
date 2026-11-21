<?php

namespace App\Http\Controllers\SchoolPanel\Setting;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Services\Setting\SupplementaryfileService\SupplementaryfileAdd;
use App\Services\Setting\SupplementaryfileService\SupplementaryfileList;
use App\Services\Setting\SupplementaryfileService\SupplementaryfileUpdate;
use App\Services\Setting\SupplementaryfileService\SupplementaryfileDelete;

class SupplementaryfileController extends Controller
{

    protected $SupplementaryfileAdd;
    protected $SupplementaryfileList;
    protected $SupplementaryfileUpdate;
    protected $SupplementaryfileDelete;


    public function __construct(SupplementaryfileAdd $SupplementaryfileAdd, SupplementaryfileList $SupplementaryfileList, SupplementaryfileUpdate $SupplementaryfileUpdate, SupplementaryfileDelete $SupplementaryfileDelete)
    {
         $this->SupplementaryfileAdd = $SupplementaryfileAdd;
         $this->SupplementaryfileList = $SupplementaryfileList;
         $this->SupplementaryfileUpdate = $SupplementaryfileUpdate;
         $this->SupplementaryfileDelete = $SupplementaryfileDelete;
    }


     public function supplementaryfile_add(Request $request,$school_username)
     {
          return $this->SupplementaryfileAdd->handle($request,$school_username);
     }

     public function supplementaryfile(Request $request,$school_username){
           return $this->SupplementaryfileList->handle($request,$school_username);
     }

      public function supplementaryfile_update(Request $request,$school_username, $id)
      {
          return $this->SupplementaryfileUpdate->handle($request,$school_username,$id);
      }


       public function supplementaryfile_delete(Request $request,$school_username, $id)
       {
           return $this->SupplementaryfileDelete->handle($request ,$school_username , $id);
       }

}
