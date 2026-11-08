<?php
namespace App\Http\Controllers\SchoolPanel\Course;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

use App\Services\Course\CoursecontentService\CoursecontentAdd;
use App\Services\Course\CoursecontentService\CoursecontentList;
use App\Services\Course\CoursecontentService\CoursecontentUpdate;
use App\Services\Course\CoursecontentService\CoursecontentDelete;

class CoursecontentController extends Controller
{

    protected $CoursecontentAdd;
    protected $CoursecontentList;
    protected $CoursecontentUpdate;
    protected $CoursecontentDelete;


    public function __construct(CoursecontentAdd $CoursecontentAdd, CoursecontentList $CoursecontentList, CoursecontentUpdate $CoursecontentUpdate, CoursecontentDelete $CoursecontentDelete)
    {
         $this->CoursecontentAdd = $CoursecontentAdd;
         $this->CoursecontentList = $CoursecontentList;
         $this->CoursecontentUpdate = $CoursecontentUpdate;
         $this->CoursecontentDelete = $CoursecontentDelete;
    }

  
     public function coursecontent_add(Request $request,$school_username)
     {
          return $this->CoursecontentAdd->handle($request,$school_username);
     }

     public function coursecontent(Request $request,$school_username){
           return $this->CoursecontentList->handle($request,$school_username);
     }

      public function coursecontent_update(Request $request,$school_username, $id)
      {
          return $this->CoursecontentUpdate->handle($request,$school_username,$id);
      }
   
 
       public function coursecontent_delete(Request $request,$school_username, $id)
       {
           return $this->CoursecontentDelete->handle($request ,$school_username , $id);
       }




}
