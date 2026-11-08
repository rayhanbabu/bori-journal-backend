<?php

namespace App\Http\Controllers\SchoolPanel\Mark;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;


use App\Services\MarkService\MarkList;
use App\Services\MarkService\MarkUpdate;
use App\Services\MarkService\MarkSubmit;
use App\Services\MarkService\ResultPublish;
use App\Services\MarkService\MeritPosition;
use App\Services\MarkService\MarkClass1;
use App\Services\MarkService\MarkUpdateClass;
use App\Services\MarkService\MarkUpdateTotalClass;
use App\Services\MarkService\MarkTeacherSubmit;
use App\Services\MarkService\CombinedMarkList;
use App\Services\MarkService\CombinedMarkSubmit;





class MarkController extends Controller
{

    protected $MarkList;
    protected $MarkUpdate;
    protected $MarkSubmit;
    protected $ResultPublish;
    protected $MeritPosition;
    protected $MarkClass1;
    protected $MarkUpdateClass;
    protected $MarkUpdateTotalClass;
    protected $MarkTeacherSubmit;
    protected $CombinedMarkList;
    protected $CombinedMarkSubmit;

    public function __construct( MarkList $MarkList, MarkUpdate $MarkUpdate,
     MarkSubmit $MarkSubmit,ResultPublish $ResultPublish, MeritPosition $MeritPosition, MarkClass1 $MarkClass1, 
     MarkUpdateClass $MarkUpdateClass, MarkUpdateTotalClass $MarkUpdateTotalClass, MarkTeacherSubmit $MarkTeacherSubmit,
     CombinedMarkList $CombinedMarkList, CombinedMarkSubmit $CombinedMarkSubmit)
    {
     
         $this->MarkList = $MarkList;
         $this->MarkUpdate = $MarkUpdate;
         $this->MarkSubmit = $MarkSubmit;
         $this->ResultPublish = $ResultPublish;
         $this->MeritPosition = $MeritPosition;
         $this->MarkClass1 = $MarkClass1;
         $this->MarkUpdateClass = $MarkUpdateClass;
         $this->MarkUpdateTotalClass = $MarkUpdateTotalClass;
         $this->MarkTeacherSubmit = $MarkTeacherSubmit;
         $this->CombinedMarkList = $CombinedMarkList;
         $this->CombinedMarkSubmit = $CombinedMarkSubmit;
    }

  
      public function mark(Request $request,$school_username){
            return $this->MarkList->handle($request,$school_username);
      }

      public function mark_update(Request $request,$school_username)
       {
           return $this->MarkUpdate->handle($request,$school_username);
       }
   
 
       public function mark_final_submit(Request $request,$school_username)
        {
            return $this->MarkSubmit->handle($request ,$school_username);
        }

            public function result_publish(Request $request,$school_username)
        {
            return $this->ResultPublish->handle($request ,$school_username);
        }

            public function merit_position(Request $request,$school_username)
        {
            return $this->MeritPosition->handle($request ,$school_username);
        }

        public function mark_class(Request $request,$school_username){
            return $this->MarkClass1->handle($request,$school_username);
        }

       public function mark_update_class(Request $request,$school_username){
            return $this->MarkUpdateClass->handle($request,$school_username);
       }

        public function mark_update_total_class(Request $request,$school_username){
                return $this->MarkUpdateTotalClass->handle($request,$school_username);
        }

        public function mark_teacher_submit(Request $request, $school_username)
        {
            return $this->MarkTeacherSubmit->handle($request, $school_username);
        }

        public function combined_mark(Request $request, $school_username)
        {
            return $this->CombinedMarkList->handle($request, $school_username);
        }

        public function combined_mark_submit(Request $request, $school_username)
        {
            return $this->CombinedMarkSubmit->handle($request, $school_username);
        }



     

}
