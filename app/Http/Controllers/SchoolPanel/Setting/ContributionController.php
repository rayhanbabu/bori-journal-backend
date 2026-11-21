<?php

namespace App\Http\Controllers\SchoolPanel\Setting;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Services\Setting\ContributionService\ContributionAdd;
use App\Services\Setting\ContributionService\ContributionList;
use App\Services\Setting\ContributionService\ContributionUpdate;
use App\Services\Setting\ContributionService\ContributionDelete;

class ContributionController extends Controller
{

    protected $ContributionAdd;
    protected $ContributionList;
    protected $ContributionUpdate;
    protected $ContributionDelete;


    public function __construct(ContributionAdd $ContributionAdd, ContributionList $ContributionList, ContributionUpdate $ContributionUpdate, ContributionDelete $ContributionDelete)
    {
         $this->ContributionAdd = $ContributionAdd;
         $this->ContributionList = $ContributionList;
         $this->ContributionUpdate = $ContributionUpdate;
         $this->ContributionDelete = $ContributionDelete;
    }


     public function contribution_add(Request $request,$school_username)
     {
          return $this->ContributionAdd->handle($request,$school_username);
     }

     public function contribution(Request $request,$school_username){
           return $this->ContributionList->handle($request,$school_username);
     }

      public function contribution_update(Request $request,$school_username, $id)
      {
          return $this->ContributionUpdate->handle($request,$school_username,$id);
      }


       public function contribution_delete(Request $request,$school_username, $id)
       {
           return $this->ContributionDelete->handle($request ,$school_username , $id);
       }

}
