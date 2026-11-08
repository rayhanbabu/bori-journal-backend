<?php

namespace App\Http\Controllers\SchoolPanel\Library;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Author;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

use App\Services\Library\AuthorService\AuthorAdd;
use App\Services\Library\AuthorService\AuthorList;
use App\Services\Library\AuthorService\AuthorUpdate;
use App\Services\Library\AuthorService\AuthorDelete;

class AuthorController extends Controller
{

    protected $AuthorAdd;
    protected $AuthorList;
    protected $AuthorUpdate;
    protected $AuthorDelete;


    public function __construct(AuthorAdd $AuthorAdd, AuthorList $AuthorList, AuthorUpdate $AuthorUpdate, AuthorDelete $AuthorDelete)
    {
         $this->AuthorAdd = $AuthorAdd;
         $this->AuthorList = $AuthorList;
         $this->AuthorUpdate = $AuthorUpdate;
         $this->AuthorDelete = $AuthorDelete;
    }

  
     public function author_add(Request $request,$school_username)
     {
          return $this->AuthorAdd->handle($request,$school_username);
     }

     public function author(Request $request,$school_username){
           return $this->AuthorList->handle($request,$school_username);
     }

      public function author_update(Request $request,$school_username, $id)
      {
          return $this->AuthorUpdate->handle($request,$school_username,$id);
      }
   
 
       public function author_delete(Request $request,$school_username, $id)
       {
           return $this->AuthorDelete->handle($request ,$school_username , $id);
       }




}
