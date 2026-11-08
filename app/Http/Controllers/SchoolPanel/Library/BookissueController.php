<?php

namespace App\Http\Controllers\SchoolPanel\Library;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Bookissue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

use App\Services\Library\BookissueService\BookissueAdd;
use App\Services\Library\BookissueService\BookissueList;
use App\Services\Library\BookissueService\BookissueReturn;
use App\Services\Library\BookissueService\BookissueDelete;

class BookissueController extends Controller
{

    protected $BookissueAdd;
    protected $BookissueList;
    protected $BookissueReturn;
    protected $BookissueDelete;


    public function __construct(BookissueAdd $BookissueAdd, BookissueList $BookissueList, BookissueReturn $BookissueReturn, BookissueDelete $BookissueDelete)
    {
         $this->BookissueAdd = $BookissueAdd;
         $this->BookissueList = $BookissueList;
         $this->BookissueReturn = $BookissueReturn;
         $this->BookissueDelete = $BookissueDelete;
    }

  
     public function bookissue_add(Request $request,$school_username)
     {
          return $this->BookissueAdd->handle($request,$school_username);
     }

     public function bookissue(Request $request,$school_username){
           return $this->BookissueList->handle($request,$school_username);
     }

      public function bookissue_return(Request $request,$school_username, $id)
      {
          return $this->BookissueReturn->handle($request,$school_username,$id);
      }
   
 
       public function bookissue_delete(Request $request,$school_username, $id)
       {
           return $this->BookissueDelete->handle($request ,$school_username , $id);
       }




}
