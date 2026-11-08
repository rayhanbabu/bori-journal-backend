<?php

namespace App\Http\Controllers\SchoolPanel\Setting;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\Setting\SettingService\SettingAdd;
use App\Services\Setting\SettingService\SettingList;
use App\Services\Setting\SettingService\SettingUpdate;

class SettingController extends Controller
{
    protected $SettingAdd;
    protected $SettingList;
    protected $SettingUpdate;

    public function __construct(
        SettingAdd $SettingAdd,
        SettingList $SettingList,
        SettingUpdate $SettingUpdate
    ) {
        $this->SettingAdd = $SettingAdd;
        $this->SettingList = $SettingList;
        $this->SettingUpdate = $SettingUpdate;
    }

    public function setting_add(Request $request, $school_username)
    {
        return $this->SettingAdd->handle($request, $school_username);
    }

    public function setting(Request $request, $school_username)
    {
        return $this->SettingList->handle($request, $school_username);
    }

    public function setting_update(Request $request, $school_username, $id)
    {
        return $this->SettingUpdate->handle($request, $school_username, $id);
    }
}
