<?php

namespace App\Http\Controllers\SchoolPanel\Setting;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Services\Setting\VolumeService\VolumeAdd;
use App\Services\Setting\VolumeService\VolumeList;
use App\Services\Setting\VolumeService\VolumeUpdate;
use App\Services\Setting\VolumeService\VolumeDelete;

class VolumeController extends Controller
{

    protected $VolumeAdd;
    protected $VolumeList;
    protected $VolumeUpdate;
    protected $VolumeDelete;


    public function __construct(VolumeAdd $VolumeAdd, VolumeList $VolumeList, VolumeUpdate $VolumeUpdate, VolumeDelete $VolumeDelete)
    {
         $this->VolumeAdd = $VolumeAdd;
         $this->VolumeList = $VolumeList;
         $this->VolumeUpdate = $VolumeUpdate;
         $this->VolumeDelete = $VolumeDelete;
    }


     public function volume_add(Request $request,$school_username)
     {
          return $this->VolumeAdd->handle($request,$school_username);
     }

     public function volume(Request $request,$school_username){
           return $this->VolumeList->handle($request,$school_username);
     }

      public function volume_update(Request $request,$school_username, $id)
      {
          return $this->VolumeUpdate->handle($request,$school_username,$id);
      }


       public function volume_delete(Request $request,$school_username, $id)
       {
           return $this->VolumeDelete->handle($request ,$school_username , $id);
       }

}
