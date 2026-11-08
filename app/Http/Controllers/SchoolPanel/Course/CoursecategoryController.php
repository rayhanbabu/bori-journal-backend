<?php
namespace App\Http\Controllers\SchoolPanel\Course;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Coursecategory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

use App\Services\Course\CoursecategoryService\CoursecategoryAdd;
use App\Services\Course\CoursecategoryService\CoursecategoryList;
use App\Services\Course\CoursecategoryService\CoursecategoryUpdate;
use App\Services\Course\CoursecategoryService\CoursecategoryDelete;

class CoursecategoryController extends Controller
{

    protected $CoursecategoryAdd;
    protected $CoursecategoryList;
    protected $CoursecategoryUpdate;
    protected $CoursecategoryDelete;


    public function __construct(CoursecategoryAdd $CoursecategoryAdd, CoursecategoryList $CoursecategoryList, CoursecategoryUpdate $CoursecategoryUpdate, CoursecategoryDelete $CoursecategoryDelete)
    {
         $this->CoursecategoryAdd = $CoursecategoryAdd;
         $this->CoursecategoryList = $CoursecategoryList;
         $this->CoursecategoryUpdate = $CoursecategoryUpdate;
         $this->CoursecategoryDelete = $CoursecategoryDelete;
    }

  
     public function coursecategory_add(Request $request,$school_username)
     {
          return $this->CoursecategoryAdd->handle($request,$school_username);
     }

     public function coursecategory(Request $request,$school_username){
           return $this->CoursecategoryList->handle($request,$school_username);
     }

      public function coursecategory_update(Request $request,$school_username, $id)
      {
          return $this->CoursecategoryUpdate->handle($request,$school_username,$id);
      }
   
 
       public function coursecategory_delete(Request $request,$school_username, $id)
       {
           return $this->CoursecategoryDelete->handle($request ,$school_username , $id);
       }




}
