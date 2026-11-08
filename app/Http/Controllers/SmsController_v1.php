<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\SmsService\SmsGroupList;
use App\Services\SmsService\SmsGroupDetail;
use App\Services\SmsService\SmsList;
use App\Services\SmsService\SmsAddV1;

class SmsController_v1 extends Controller
{
    protected $SmsGroupList;
    protected $SmsGroupDetail;
    protected $SmsList;
    protected $SmsAddV1;

    public function __construct(
        SmsGroupList $SmsGroupList,
        SmsGroupDetail $SmsGroupDetail,
        SmsList $SmsList,
        SmsAddV1 $SmsAddV1
    ) {
        $this->SmsGroupList = $SmsGroupList;
        $this->SmsGroupDetail = $SmsGroupDetail;
        $this->SmsList = $SmsList;
        $this->SmsAddV1 = $SmsAddV1;
    }

    public function sms_group_list(Request $request)
    {
        return $this->SmsGroupList->handle($request);
    }

    public function sms_list(Request $request, $school_username)
    {
        return $this->SmsList->handle($request, $school_username);
    }

    public function sms_group_detail(Request $request, $school_username, $smsgroup_id)
    {
        return $this->SmsGroupDetail->handle($request, $school_username, $smsgroup_id);
    }

    public function sms_add_v1(Request $request)
    {
        return $this->SmsAddV1->handle($request);
    }
}
