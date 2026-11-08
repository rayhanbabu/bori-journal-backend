<?php

namespace App\Http\Controllers\Settlement;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\User_role;
use Illuminate\Support\Facades\DB;
use App\Http\Resources\ManagerResource;
use Illuminate\Support\Facades\File;

use App\Services\SettlementService\SettlementAdd;
use App\Services\SettlementService\SettlementList;
use App\Services\SettlementService\SettlementUpdate;
use App\Services\SettlementService\SettlementDelete;

class SettlementController extends Controller
{
    protected $settlementAdd;
    protected $settlementList;
    protected $settlementUpdate;
    protected $settlementDelete;


    public function __construct(SettlementAdd $settlementAdd, SettlementList $settlementList, SettlementUpdate $settlementUpdate, SettlementDelete $settlementDelete)
    {
        $this->settlementAdd = $settlementAdd;
        $this->settlementList = $settlementList;
        $this->settlementUpdate = $settlementUpdate;
        $this->settlementDelete = $settlementDelete;
    }


     public function settlement_add(Request $request)
     {
         return $this->settlementAdd->handle($request);
     }

     public function settlement_list(Request $request){
           return $this->settlementList->handle($request);
     }

      public function settlement_update(Request $request, $id)
      {
          return $this->settlementUpdate->handle($request, $id);
      }

  

       public function settlement_delete(Request $request, $id)
       {
           return $this->settlementDelete->handle($request, $id);
       }




}
