<?php

namespace App\Http\Controllers\SchoolPanel\Library;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Bookcategory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

use App\Services\Library\BookcategoryService\BookcategoryAdd;
use App\Services\Library\BookcategoryService\BookcategoryList;
use App\Services\Library\BookcategoryService\BookcategoryUpdate;
use App\Services\Library\BookcategoryService\BookcategoryDelete;

class BookcategoryController extends Controller
{

    protected $BookcategoryAdd;
    protected $BookcategoryList;
    protected $BookcategoryUpdate;
    protected $BookcategoryDelete;


    public function __construct(BookcategoryAdd $BookcategoryAdd, BookcategoryList $BookcategoryList, BookcategoryUpdate $BookcategoryUpdate, BookcategoryDelete $BookcategoryDelete)
    {
         $this->BookcategoryAdd = $BookcategoryAdd;
         $this->BookcategoryList = $BookcategoryList;
         $this->BookcategoryUpdate = $BookcategoryUpdate;
         $this->BookcategoryDelete = $BookcategoryDelete;
    }

  
     public function bookcategory_add(Request $request,$school_username)
     {
          return $this->BookcategoryAdd->handle($request,$school_username);
     }

     public function bookcategory(Request $request,$school_username){
           return $this->BookcategoryList->handle($request,$school_username);
     }

      public function bookcategory_update(Request $request,$school_username, $id)
      {
          return $this->BookcategoryUpdate->handle($request,$school_username,$id);
      }
   
 
       public function bookcategory_delete(Request $request,$school_username, $id)
       {
           return $this->BookcategoryDelete->handle($request ,$school_username , $id);
       }




}
