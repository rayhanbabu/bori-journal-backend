<?php

namespace App\Http\Controllers\SchoolPanel\Setting;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

use App\Services\BatchService\BatchAdd;
use App\Services\BatchService\BatchList;
use App\Services\BatchService\BatchUpdate;
use App\Services\BatchService\BatchDelete;

class BatchController extends Controller
{

    protected $BatchAdd;
    protected $BatchList;
    protected $BatchUpdate;
    protected $BatchDelete;


    public function __construct(BatchAdd $BatchAdd, BatchList $BatchList, BatchUpdate $BatchUpdate, BatchDelete $BatchDelete)
    {
         $this->BatchAdd = $BatchAdd;
         $this->BatchList = $BatchList;
         $this->BatchUpdate = $BatchUpdate;
         $this->BatchDelete = $BatchDelete;
    }

  
     public function batch_add(Request $request,$school_username)
     {
          return $this->BatchAdd->handle($request,$school_username);
     }

     public function batch(Request $request,$school_username){
           return $this->BatchList->handle($request,$school_username);
     }

      public function batch_update(Request $request,$school_username, $id)
      {
          return $this->BatchUpdate->handle($request,$school_username,$id);
      }
   
 
       public function batch_delete(Request $request,$school_username, $id)
       {
           return $this->BatchDelete->handle($request ,$school_username , $id);
       }




}
