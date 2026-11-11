<?php

namespace App\Http\Controllers\SchoolPanel\Setting;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Contactus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

use App\Services\Setting\ContactusService\ContactusAdd;
use App\Services\Setting\ContactusService\ContactusList;
use App\Services\Setting\ContactusService\ContactusUpdate;
use App\Services\Setting\ContactusService\ContactusDelete;

class ContactusController extends Controller
{

    protected $ContactusAdd;
    protected $ContactusList;
    protected $ContactusUpdate;
    protected $ContactusDelete;

    public function __construct(ContactusAdd $ContactusAdd, ContactusList $ContactusList,
                  ContactusUpdate $ContactusUpdate, ContactusDelete $ContactusDelete)
    {
         $this->ContactusAdd = $ContactusAdd;
         $this->ContactusList = $ContactusList;
         $this->ContactusUpdate = $ContactusUpdate;
         $this->ContactusDelete = $ContactusDelete;
    }

  
     public function contactus_add(Request $request,$school_username)
     {
          return $this->ContactusAdd->handle($request,$school_username);
     }

     public function contactus(Request $request,$school_username){
           return $this->ContactusList->handle($request,$school_username);
     }

      public function contactus_update(Request $request,$school_username, $id)
      {
          return $this->ContactusUpdate->handle($request,$school_username,$id);
      }
   
 
       public function contactus_delete(Request $request,$school_username, $id)
       {
           return $this->ContactusDelete->handle($request ,$school_username , $id);
       }




}
