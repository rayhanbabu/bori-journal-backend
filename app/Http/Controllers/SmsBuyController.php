<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\SmsBuyService\SmsBuyAdd;
use App\Services\SmsBuyService\SchoolAdminSmsBuyAdd;
use App\Services\SmsBuyService\SchoolAdminSmsBuyList;
use App\Services\SmsBuyService\AvailableSms;
use App\Services\SmsBuyService\SmsBuyList;
use App\Services\SmsBuyService\SmsBuyUpdate;
use App\Services\SmsBuyService\SmsBuyDelete;
use App\Services\SmsBuyService\SmsBuyStatus;

class SmsBuyController extends Controller
{
    protected $SmsBuyAdd;
    protected $SchoolAdminSmsBuyAdd;
    protected $SchoolAdminSmsBuyList;
    protected $AvailableSms;
    protected $SmsBuyList;
    protected $SmsBuyUpdate;
    protected $SmsBuyDelete;
    protected $SmsBuyStatus;

    public function __construct(
        SmsBuyAdd $SmsBuyAdd,
        SchoolAdminSmsBuyAdd $SchoolAdminSmsBuyAdd,
        SchoolAdminSmsBuyList $SchoolAdminSmsBuyList,
        AvailableSms $AvailableSms,
        SmsBuyList $SmsBuyList,
        SmsBuyUpdate $SmsBuyUpdate,
        SmsBuyDelete $SmsBuyDelete,
        SmsBuyStatus $SmsBuyStatus
    ) {
        $this->SmsBuyAdd = $SmsBuyAdd;
        $this->SchoolAdminSmsBuyAdd = $SchoolAdminSmsBuyAdd;
        $this->SchoolAdminSmsBuyList = $SchoolAdminSmsBuyList;
        $this->AvailableSms = $AvailableSms;
        $this->SmsBuyList = $SmsBuyList;
        $this->SmsBuyUpdate = $SmsBuyUpdate;
        $this->SmsBuyDelete = $SmsBuyDelete;
        $this->SmsBuyStatus = $SmsBuyStatus;
    }

    public function sms_buy_add(Request $request)
    {
        return $this->SmsBuyAdd->handle($request);
    }

    public function school_admin_sms_buy_add(Request $request, $school_username)
    {
        return $this->SchoolAdminSmsBuyAdd->handle($request, $school_username);
    }

    public function school_admin_sms_buy_list(Request $request, $school_username)
    {
        return $this->SchoolAdminSmsBuyList->handle($request, $school_username);
    }

    public function available_sms(Request $request, $school_username)
    {
        return $this->AvailableSms->handle($request, $school_username);
    }

    public function sms_buy_list(Request $request)
    {
        return $this->SmsBuyList->handle($request);
    }

    public function sms_buy_update(Request $request, $id)
    {
        return $this->SmsBuyUpdate->handle($request, $id);
    }

    public function sms_buy_delete(Request $request, $id)
    {
        return $this->SmsBuyDelete->handle($request, $id);
    }

    public function sms_buy_status(Request $request, $id)
    {
        return $this->SmsBuyStatus->handle($request, $id);
    }
}
