<?php
namespace App\Http\Controllers\SchoolPanel\Course;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Course;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

use App\Services\Course\CourseService\CourseAdd;
use App\Services\Course\CourseService\CourseList;
use App\Services\Course\CourseService\CourseUpdate;
use App\Services\Course\CourseService\CourseDelete;

class CourseController extends Controller
{

    protected $CourseAdd;
    protected $CourseList;
    protected $CourseUpdate;
    protected $CourseDelete;


    public function __construct(CourseAdd $CourseAdd, CourseList $CourseList, CourseUpdate $CourseUpdate, CourseDelete $CourseDelete)
    {
         $this->CourseAdd = $CourseAdd;
         $this->CourseList = $CourseList;
         $this->CourseUpdate = $CourseUpdate;
         $this->CourseDelete = $CourseDelete;
    }

  
     public function course_add(Request $request,$school_username)
     {
          return $this->CourseAdd->handle($request,$school_username);
     }

     public function course(Request $request,$school_username){
           return $this->CourseList->handle($request,$school_username);
     }

      public function course_update(Request $request,$school_username, $id)
      {
          return $this->CourseUpdate->handle($request,$school_username,$id);
      }
   
 
       public function course_delete(Request $request,$school_username, $id)
       {
           return $this->CourseDelete->handle($request ,$school_username , $id);
       }




}
