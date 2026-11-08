<?php

namespace App\Http\Controllers\SchoolPanel\Library;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Book;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

use App\Services\Library\BookService\BookAdd;
use App\Services\Library\BookService\BookListShow;
use App\Services\Library\BookService\BookUpdate;
use App\Services\Library\BookService\BookDelete;
use App\Services\Library\BookService\BookCopy;
use App\Services\Library\BookService\UniqueBook;



class BookController extends Controller
{

    protected $BookAdd;
    protected $BookListShow;
    protected $BookUpdate;
    protected $BookDelete;
    protected $BookCopy;
    protected $UniqueBook;


    public function __construct(BookAdd $BookAdd, BookListShow $BookListShow, BookUpdate $BookUpdate, BookDelete $BookDelete,
     BookCopy $BookCopy, UniqueBook $UniqueBook)
    {
         $this->BookAdd = $BookAdd;
         $this->BookListShow = $BookListShow;
         $this->BookUpdate = $BookUpdate;
         $this->BookDelete = $BookDelete;
         $this->BookCopy = $BookCopy;
        $this->UniqueBook = $UniqueBook;

    }

     public function book_add(Request $request,$school_username)
     {
          return $this->BookAdd->handle($request,$school_username);
     }

     public function book(Request $request,$school_username){
           return $this->BookListShow->handle($request,$school_username);
     }

      public function book_update(Request $request,$school_username, $id)
      {
          return $this->BookUpdate->handle($request,$school_username,$id);
      }
   
 
       public function book_delete(Request $request,$school_username, $id)
       {
           return $this->BookDelete->handle($request ,$school_username , $id);
       }

       public function book_copy(Request $request,$school_username, $id)
       {
           return $this->BookCopy->handle($request ,$school_username , $id);
       }

         public function unique_book(Request $request,$school_username)
       {
           return $this->UniqueBook->handle($request ,$school_username);
       }




}
