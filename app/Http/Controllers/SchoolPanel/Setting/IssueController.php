<?php

namespace App\Http\Controllers\SchoolPanel\Setting;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Services\Setting\IssueService\IssueAdd;
use App\Services\Setting\IssueService\IssueList;
use App\Services\Setting\IssueService\IssueUpdate;
use App\Services\Setting\IssueService\IssueDelete;

class IssueController extends Controller
{

    protected $IssueAdd;
    protected $IssueList;
    protected $IssueUpdate;
    protected $IssueDelete;


    public function __construct(IssueAdd $IssueAdd, IssueList $IssueList, IssueUpdate $IssueUpdate, IssueDelete $IssueDelete)
    {
         $this->IssueAdd = $IssueAdd;
         $this->IssueList = $IssueList;
         $this->IssueUpdate = $IssueUpdate;
         $this->IssueDelete = $IssueDelete;
    }


     public function issue_add(Request $request,$school_username)
     {
          return $this->IssueAdd->handle($request,$school_username);
     }

     public function issue(Request $request,$school_username){
           return $this->IssueList->handle($request,$school_username);
     }

      public function issue_update(Request $request,$school_username, $id)
      {
          return $this->IssueUpdate->handle($request,$school_username,$id);
      }


       public function issue_delete(Request $request,$school_username, $id)
       {
           return $this->IssueDelete->handle($request ,$school_username , $id);
       }

}
