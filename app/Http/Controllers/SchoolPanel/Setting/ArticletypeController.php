<?php

namespace App\Http\Controllers\SchoolPanel\Setting;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Services\Setting\ArticletypeService\ArticletypeAdd;
use App\Services\Setting\ArticletypeService\ArticletypeList;
use App\Services\Setting\ArticletypeService\ArticletypeUpdate;
use App\Services\Setting\ArticletypeService\ArticletypeDelete;

class ArticletypeController extends Controller
{

    protected $ArticletypeAdd;
    protected $ArticletypeList;
    protected $ArticletypeUpdate;
    protected $ArticletypeDelete;


    public function __construct(ArticletypeAdd $ArticletypeAdd, ArticletypeList $ArticletypeList, ArticletypeUpdate $ArticletypeUpdate, ArticletypeDelete $ArticletypeDelete)
    {
         $this->ArticletypeAdd = $ArticletypeAdd;
         $this->ArticletypeList = $ArticletypeList;
         $this->ArticletypeUpdate = $ArticletypeUpdate;
         $this->ArticletypeDelete = $ArticletypeDelete;
    }


     public function articletype_add(Request $request,$school_username)
     {
          return $this->ArticletypeAdd->handle($request,$school_username);
     }

     public function articletype(Request $request,$school_username){
           return $this->ArticletypeList->handle($request,$school_username);
     }

      public function articletype_update(Request $request,$school_username, $id)
      {
          return $this->ArticletypeUpdate->handle($request,$school_username,$id);
      }


       public function articletype_delete(Request $request,$school_username, $id)
       {
           return $this->ArticletypeDelete->handle($request ,$school_username , $id);
       }

}
