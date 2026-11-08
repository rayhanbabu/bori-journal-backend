<?php

namespace App\Http\Controllers\SchoolPanel\ClassRoom;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

use App\Services\ClassRoomService\ClassRoomAdd;
use App\Services\ClassRoomService\ClassRoomList;
use App\Services\ClassRoomService\ClassRoomUpdate;
use App\Services\ClassRoomService\ClassRoomDelete;



class ClassRoomController extends Controller
{

    protected $ClassRoomAdd;
    protected $ClassRoomList;
    protected $ClassRoomUpdate;
    protected $ClassRoomDelete;



    public function __construct(ClassRoomAdd $ClassRoomAdd, ClassRoomList $ClassRoomList, ClassRoomUpdate $ClassRoomUpdate 
    , ClassRoomDelete $ClassRoomDelete)
    {
         $this->ClassRoomAdd = $ClassRoomAdd;
         $this->ClassRoomList = $ClassRoomList;
         $this->ClassRoomUpdate = $ClassRoomUpdate;
         $this->ClassRoomDelete = $ClassRoomDelete;      
    }


     public function classroom_add(Request $request,$school_username)
     {
          return $this->ClassRoomAdd->handle($request,$school_username);
     }


     public function classroom_list(Request $request,$school_username){
           return $this->ClassRoomList->handle($request,$school_username);
     }


      public function classroom_update(Request $request,$school_username, $id)
      {
          return $this->ClassRoomUpdate->handle($request,$school_username,$id);
      }


       public function classroom_delete(Request $request,$school_username, $id)
       {
           return $this->ClassRoomDelete->handle($request ,$school_username , $id);
       }


}
