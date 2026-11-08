<?php

namespace App\Http\Controllers\SchoolPanel\Library;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Bookshelf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

use App\Services\Library\BookshelfService\BookshelfAdd;
use App\Services\Library\BookshelfService\BookshelfList;
use App\Services\Library\BookshelfService\BookshelfUpdate;
use App\Services\Library\BookshelfService\BookshelfDelete;

class BookshelfController extends Controller
{

    protected $BookshelfAdd;
    protected $BookshelfList;
    protected $BookshelfUpdate;
    protected $BookshelfDelete;


    public function __construct(BookshelfAdd $BookshelfAdd, BookshelfList $BookshelfList, BookshelfUpdate $BookshelfUpdate, BookshelfDelete $BookshelfDelete)
    {
         $this->BookshelfAdd = $BookshelfAdd;
         $this->BookshelfList = $BookshelfList;
         $this->BookshelfUpdate = $BookshelfUpdate;
         $this->BookshelfDelete = $BookshelfDelete;
    }

  
     public function bookshelf_add(Request $request,$school_username)
     {
          return $this->BookshelfAdd->handle($request,$school_username);
     }

     public function bookshelf(Request $request,$school_username){
           return $this->BookshelfList->handle($request,$school_username);
     }

      public function bookshelf_update(Request $request,$school_username, $id)
      {
          return $this->BookshelfUpdate->handle($request,$school_username,$id);
      }
   
 
       public function bookshelf_delete(Request $request,$school_username, $id)
       {
           return $this->BookshelfDelete->handle($request ,$school_username , $id);
       }




}
