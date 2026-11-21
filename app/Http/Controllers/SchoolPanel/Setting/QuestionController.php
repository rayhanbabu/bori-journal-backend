<?php

namespace App\Http\Controllers\SchoolPanel\Setting;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Services\Setting\QuestionService\QuestionAdd;
use App\Services\Setting\QuestionService\QuestionList;
use App\Services\Setting\QuestionService\QuestionUpdate;
use App\Services\Setting\QuestionService\QuestionDelete;

class QuestionController extends Controller
{

    protected $QuestionAdd;
    protected $QuestionList;
    protected $QuestionUpdate;
    protected $QuestionDelete;


    public function __construct(QuestionAdd $QuestionAdd, QuestionList $QuestionList, QuestionUpdate $QuestionUpdate, QuestionDelete $QuestionDelete)
    {
         $this->QuestionAdd = $QuestionAdd;
         $this->QuestionList = $QuestionList;
         $this->QuestionUpdate = $QuestionUpdate;
         $this->QuestionDelete = $QuestionDelete;
    }


     public function question_add(Request $request,$school_username)
     {
          return $this->QuestionAdd->handle($request,$school_username);
     }

     public function question(Request $request,$school_username){
           return $this->QuestionList->handle($request,$school_username);
     }

      public function question_update(Request $request,$school_username, $id)
      {
          return $this->QuestionUpdate->handle($request,$school_username,$id);
      }


       public function question_delete(Request $request,$school_username, $id)
       {
           return $this->QuestionDelete->handle($request ,$school_username , $id);
       }

}
