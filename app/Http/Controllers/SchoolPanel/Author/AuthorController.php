<?php

namespace App\Http\Controllers\SchoolPanel\Author;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Services\AuthorService\AuthorRegister;
use App\Services\AuthorService\AuthorList;
use App\Services\AuthorService\AuthorUpdate;
use App\Services\AuthorService\AuthorDelete;

class AuthorController extends Controller
{

    protected $AuthorRegister;
    protected $AuthorList;
    protected $AuthorUpdate;
    protected $AuthorDelete;


    public function __construct(AuthorRegister $AuthorRegister, AuthorList $AuthorList, AuthorUpdate $AuthorUpdate, AuthorDelete $AuthorDelete)
    {
         $this->AuthorRegister = $AuthorRegister;
         $this->AuthorList = $AuthorList;
         $this->AuthorUpdate = $AuthorUpdate;
         $this->AuthorDelete = $AuthorDelete;
    }


     public function author_register(Request $request,$school_username)
     {
          return $this->AuthorRegister->handle($request,$school_username);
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
