<?php

namespace App\Http\Controllers\SchoolPanel\Library;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Publisher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

use App\Services\Library\PublisherService\PublisherAdd;
use App\Services\Library\PublisherService\PublisherList;
use App\Services\Library\PublisherService\PublisherUpdate;
use App\Services\Library\PublisherService\PublisherDelete;

class PublisherController extends Controller
{

    protected $PublisherAdd;
    protected $PublisherList;
    protected $PublisherUpdate;
    protected $PublisherDelete;


    public function __construct(PublisherAdd $PublisherAdd, PublisherList $PublisherList, PublisherUpdate $PublisherUpdate, PublisherDelete $PublisherDelete)
    {
         $this->PublisherAdd = $PublisherAdd;
         $this->PublisherList = $PublisherList;
        $this->PublisherUpdate = $PublisherUpdate;
         $this->PublisherDelete = $PublisherDelete;
    }

  
     public function publisher_add(Request $request,$school_username)
     {
          return $this->PublisherAdd->handle($request,$school_username);
     }

     public function publisher(Request $request,$school_username){
           return $this->PublisherList->handle($request,$school_username);
     }

      public function publisher_update(Request $request,$school_username, $id)
      {
          return $this->PublisherUpdate->handle($request,$school_username,$id);
      }
   
 
       public function publisher_delete(Request $request,$school_username, $id)
       {
           return $this->PublisherDelete->handle($request ,$school_username , $id);
       }




}
